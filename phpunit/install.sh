#!/usr/bin/env bash

if [ $# -lt 3 ]; then
	echo "usage: $0 <db-name> <db-user> <db-pass> [db-host] [wp-version]"
	exit 1
fi

DB_NAME=$1
DB_USER=$2
DB_PASS=$3
DB_HOST=${4-localhost}
WP_VERSION=${5-latest}

TMPDIR=${TMPDIR-/tmp}
TMPDIR=$(echo $TMPDIR | sed -e "s/\/$//")
WP_TESTS_DIR=${WP_TESTS_DIR-$TMPDIR/wordpress-tests-lib}
WP_CORE_DIR=${WP_CORE_DIR-$TMPDIR/wordpress/}

RETRIES=5
SLEEP=10

download_and_extract_wordpress_develop() {
	local ref=$1
	local archive_url=$2
	local dest_dir=$3

	rm -rf "$dest_dir"
	mkdir -p "$dest_dir"

	local archive_file
	archive_file=$(mktemp)
	if ! retry_run curl -fsSL "$archive_url" -o "$archive_file"; then
		rm -f "$archive_file"
		return 1
	fi

	if ! tar -xzf "$archive_file" -C "$dest_dir" --strip-components=1; then
		rm -f "$archive_file"
		return 1
	fi

	rm -f "$archive_file"
	return 0
}

# retry_run: run a command and retry on failure
retry_run() {
	local n=0
	until "$@"; do
		n=$((n+1))
		if [ $n -ge $RETRIES ]; then
			echo "Command failed after $RETRIES attempts: $@" >&2
			return 1
		fi
		echo "Command failed. Retrying in $SLEEP seconds... ($n/$RETRIES)" >&2
		sleep $SLEEP
	done
	return 0
}

# Resolve released WordPress versions to their exact official tag. GitHub's
# wordpress-develop 7.x refs are maintenance branches, not release tags.
if [[ $WP_VERSION == 'trunk' ]]; then
	WP_TESTS_TAG='trunk'
	WP_RELEASE=''
elif [[ $WP_VERSION =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
	WP_RELEASE="${WP_VERSION%.0}"
elif [[ $WP_VERSION =~ ^[0-9]+\.[0-9]+$ ]]; then
	TMP_VER_FILE=$(mktemp)
	if ! retry_run curl -fsSL https://api.wordpress.org/core/stable-check/1.0/ -o "$TMP_VER_FILE"; then
		rm -f "$TMP_VER_FILE"
		exit 1
	fi
	WP_RELEASE=$(php -r '
		$versions = json_decode(file_get_contents($argv[1]), true);
		$series = $argv[2];
		if (!is_array($versions)) exit(1);
		$latest = "";
		foreach (array_keys($versions) as $version) {
			if ($version !== $series && !preg_match("/^" . preg_quote($series, "/") . "\\.[0-9]+$/", $version)) continue;
			if ($latest === "" || version_compare($version, $latest, ">")) $latest = $version;
		}
		if ($latest === "") exit(1);
		echo $latest;
	' "$TMP_VER_FILE" "$WP_VERSION")
	rm -f "$TMP_VER_FILE"
elif [[ $WP_VERSION == 'latest' ]]; then
	TMP_VER_FILE=$(mktemp)
	if ! retry_run curl -fsSL https://api.wordpress.org/core/version-check/1.1/ -o "$TMP_VER_FILE"; then
		rm -f "$TMP_VER_FILE"
		exit 1
	fi
	WP_RELEASE=$(tail -1 "$TMP_VER_FILE")
	rm -f "$TMP_VER_FILE"
else
	echo "Unsupported WordPress version: $WP_VERSION" >&2
	exit 1
fi

if [[ $WP_VERSION != 'trunk' ]]; then
	if [[ ! $WP_RELEASE =~ ^[0-9]+\.[0-9]+(\.[0-9]+)?$ ]]; then
		echo "Failed to resolve a stable WordPress release for $WP_VERSION" >&2
		exit 1
	fi
	WP_TESTS_TAG="tags/$WP_RELEASE"
fi
echo "WordPress requested: $WP_VERSION; resolved: ${WP_RELEASE:-trunk}"

set -e

install_wp_and_test_suite() {
	local wp_develop_dir="$TMPDIR/wordpress-develop"
	local wp_develop_url=""
	local wp_develop_ref=""

	if [[ $WP_TESTS_TAG == trunk ]]; then
		wp_develop_ref="refs/heads/trunk"
	else
		local release_tag="$WP_RELEASE"
		if [[ $release_tag =~ ^[0-9]+\.[0-9]+$ ]]; then
			release_tag="$release_tag.0"
		fi
		wp_develop_ref="refs/tags/$release_tag"
	fi
	wp_develop_url="https://codeload.github.com/WordPress/wordpress-develop/tar.gz/${wp_develop_ref}"

	# Use the official built core for stable releases and the matching development
	# tag for the test library below. Only trunk uses development source.
	if [ ! -d "$WP_CORE_DIR" ]; then
		mkdir -p "$WP_CORE_DIR"
		if [[ -n "$WP_RELEASE" ]]; then
			if ! download_and_extract_wordpress_develop "refs/tags/$WP_RELEASE" "https://downloads.wordpress.org/release/wordpress-$WP_RELEASE.tar.gz" "$WP_CORE_DIR"; then
				echo "Failed to download WordPress $WP_RELEASE" >&2
				return 1
			fi
		elif [[ -n "$wp_develop_url" ]] && download_and_extract_wordpress_develop "$wp_develop_ref" "$wp_develop_url" "$wp_develop_dir"; then
			rm -rf "$WP_CORE_DIR"
			mkdir -p "$WP_CORE_DIR"
			cp -R "$wp_develop_dir/src/." "$WP_CORE_DIR"
		else
			retry_run svn co --quiet https://develop.svn.wordpress.org/${WP_TESTS_TAG}/src/ "$WP_CORE_DIR"
		fi
	fi

	if [[ -n "$WP_RELEASE" ]]; then
		php -r 'require $argv[1] . "/wp-includes/version.php"; if ($wp_version !== $argv[2]) { fwrite(STDERR, "Unexpected installed WordPress: " . $wp_version . "\n"); exit(1); } echo "Verified WordPress release " . $wp_version . "\n";' "$WP_CORE_DIR" "$WP_RELEASE"
	fi

	# set up testing suite if it doesn't yet exist
	if [ ! -d "$WP_TESTS_DIR" ]; then
		# The exact release tag includes the matching PHPUnit library; the GitHub
		# runner does not currently ship Subversion.
		mkdir -p "$WP_TESTS_DIR"
		if [[ -n "$WP_RELEASE" ]]; then
			if download_and_extract_wordpress_develop "$wp_develop_ref" "$wp_develop_url" "$wp_develop_dir"; then
				php -r 'require $argv[1] . "/src/wp-includes/version.php"; if (preg_replace("/-src$/", "", $wp_version) !== $argv[2]) exit(1); echo "Verified matching WordPress test library " . $wp_version . "\n";' "$wp_develop_dir" "$WP_RELEASE"
			fi
		fi
		if [[ -n "$wp_develop_url" ]] && [ -d "$wp_develop_dir/tests/phpunit" ]; then
			cp -R "$wp_develop_dir/tests/phpunit/includes" "$WP_TESTS_DIR/includes"
			cp -R "$wp_develop_dir/tests/phpunit/data" "$WP_TESTS_DIR/data"
		else
			# Fallback to SVN if GitHub is unavailable.
			retry_run svn co --quiet https://develop.svn.wordpress.org/${WP_TESTS_TAG}/tests/phpunit/includes/ "$WP_TESTS_DIR/includes"
			retry_run svn co --quiet https://develop.svn.wordpress.org/${WP_TESTS_TAG}/tests/phpunit/data/ "$WP_TESTS_DIR/data"
		fi
	fi

	if [ ! -f "$WP_TESTS_DIR/wp-tests-config.php" ]; then
		# download wp-tests-config-sample.php with retries
		if [ -f "$wp_develop_dir/wp-tests-config-sample.php" ]; then
			cp "$wp_develop_dir/wp-tests-config-sample.php" "$WP_TESTS_DIR/wp-tests-config.php"
		else
			retry_run curl -sSL https://develop.svn.wordpress.org/${WP_TESTS_TAG}/wp-tests-config-sample.php -o "$WP_TESTS_DIR/wp-tests-config.php"
		fi
		# remove all forward slashes in the end
		WP_CORE_DIR=$(echo $WP_CORE_DIR | sed "s:/\+$::")
		sed -i.bak "s:dirname( __FILE__ ) . '/src/':'$WP_CORE_DIR/':" "$WP_TESTS_DIR"/wp-tests-config.php
		sed -i.bak "s/youremptytestdbnamehere/$DB_NAME/" "$WP_TESTS_DIR"/wp-tests-config.php
		sed -i.bak "s/yourusernamehere/$DB_USER/" "$WP_TESTS_DIR"/wp-tests-config.php
		sed -i.bak "s/yourpasswordhere/$DB_PASS/" "$WP_TESTS_DIR"/wp-tests-config.php
		sed -i.bak "s|localhost|${DB_HOST}|" "$WP_TESTS_DIR"/wp-tests-config.php
		rm -f "$WP_TESTS_DIR"/wp-tests-config.php.bak
	fi

}

install_db() {
	# parse DB_HOST for port or socket references
	local PARTS=(${DB_HOST//\:/ })
	local DB_HOSTNAME=${PARTS[0]};
	local DB_SOCK_OR_PORT=${PARTS[1]};
	local EXTRA=""

	if ! [ -z $DB_HOSTNAME ] ; then
		if [ $(echo $DB_SOCK_OR_PORT | grep -e '^[0-9]\{1,\}$') ]; then
			EXTRA=" --host=$DB_HOSTNAME --port=$DB_SOCK_OR_PORT --protocol=tcp"
		elif ! [ -z $DB_SOCK_OR_PORT ] ; then
			EXTRA=" --socket=$DB_SOCK_OR_PORT"
		elif ! [ -z $DB_HOSTNAME ] ; then
			EXTRA=" --host=$DB_HOSTNAME --protocol=tcp"
		fi
	fi

	# create database
	mysqladmin create $DB_NAME --user="$DB_USER" --password="$DB_PASS"$EXTRA
}

install_wp_and_test_suite
install_db
