#!/bin/bash
# Build script for creating distribution zip
# Only includes production files and runtime dependencies

set -e

PLUGIN_SLUG="contextual-related-posts"
BUILD_DIR="build"
TEMP_DIR="$BUILD_DIR/$PLUGIN_SLUG"

echo "Creating distribution zip for $PLUGIN_SLUG..."

# Clean build directory
rm -rf "$BUILD_DIR"
mkdir -p "$TEMP_DIR"

# Build production vendor with Composer autoloader.
echo "Building production vendor..."
composer build:vendor

# Copy plugin files (excluding dev/build artifacts and all of vendor)
echo "Copying plugin files..."
rsync -av --exclude-from=- . "$TEMP_DIR/" <<EOF
.*
.git/
.github/
node_modules/
phpcompat-tools/
phpstan-stubs/
phpunit/
/build/
vendor/
dev-helpers/
dev-tools/
wporg-assets/
test-tools/
docs/
build-assets.js
eslint.config.*
*.dist
*.yml
*.neon
composer.json
composer.lock
package.json
package-lock.json
pnpm-lock.yaml
pnpm-workspace.yaml
phpstan-bootstrap.php
build-zip.sh
CODE_OF_CONDUCT.md
CONTRIBUTING.md
ISSUE_TEMPLATE.md
PULL_REQUEST_TEMPLATE.md
CLAUDE.md
ABILITIES-CLI-MAPPING.md
AGENTS.md
EOF

# Copy runtime Composer dependencies and generated autoloader.
# The package paths are derived from composer.lock's non-dev packages, so adding a
# runtime dependency to composer.json ships it automatically — no edit here.
echo "Copying vendor dependencies..."
if [ ! -f "vendor/autoload.php" ] || [ ! -d "vendor/composer" ]; then
    echo "Error: Composer autoloader not found. Run 'composer build:vendor' first." >&2
    exit 1
fi

VENDOR_PACKAGES=$(php -r '
    $lock = json_decode( file_get_contents( "composer.lock" ), true );
    if ( empty( $lock["packages"] ) || ! is_array( $lock["packages"] ) ) {
        exit( 1 );
    }
    foreach ( $lock["packages"] as $package ) {
        $name = $package["name"] ?? "";
        if ( ! preg_match( "~^[a-z0-9][a-z0-9_.-]*/[a-z0-9][a-z0-9_.-]*$~iD", $name ) ) {
            exit( 1 );
        }
        echo $name, PHP_EOL;
    }
') || {
    echo "Error: could not derive runtime packages from composer.lock." >&2
    exit 1
}

while IFS= read -r package; do
    if [ ! -d "vendor/$package" ]; then
        echo "Error: vendor/$package not found. Run 'composer build:vendor' first." >&2
        exit 1
    fi
    extra_excludes=()
    case "$package" in
        shuchkin/simplexlsxgen) extra_excludes=(--exclude='/books.png' --exclude='/styles.png' --exclude='/datatypes.png') ;;
        jaybizzle/crawler-detect) extra_excludes=(--exclude='/raw/' --exclude='/export.php') ;;
        matthiasmullie/minify) extra_excludes=(--exclude='/bin/') ;;
    esac
    mkdir -p "$TEMP_DIR/vendor/$package"
    rsync -a --exclude='.*' --exclude='/composer.json' --exclude='/composer.lock' \
        --exclude='/README*' --exclude='/CHANGELOG*' --exclude='/SECURITY.md' \
        --exclude='/examples/' --exclude='/tests/' --exclude='/docs/' \
        --exclude='/phpstan*.neon*' --exclude='/phpunit.xml*' "${extra_excludes[@]}" \
        "vendor/$package/" "$TEMP_DIR/vendor/$package/"
    echo "  + vendor/$package"
done <<< "$VENDOR_PACKAGES"
cp -r vendor/composer "$TEMP_DIR/vendor/"
cp vendor/autoload.php "$TEMP_DIR/vendor/"

# Create zip
echo "Creating zip file..."
cd "$BUILD_DIR"
zip -r "$PLUGIN_SLUG.zip" "$PLUGIN_SLUG/" -q

echo "✓ Distribution zip created: $BUILD_DIR/$PLUGIN_SLUG.zip"
cd ..

# Show zip contents summary
echo ""
echo "Zip contents summary:"
unzip -l "$BUILD_DIR/$PLUGIN_SLUG.zip" | tail -1
