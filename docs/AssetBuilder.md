# AssetBuilder Documentation

The AssetBuilder system provides automated asset compilation for the Gazelle project, supporting SCSS compilation, JavaScript bundling, and development hot-reload functionality.

## Overview

The system consists of two main components:

1. **PHP AssetBuilder** (`app/AssetBuilder.php`) - Server-side asset management
2. **Node.js AssetBuilder** (`bin/asset-builder.mjs`) - Advanced compilation with file watching

## Features

### SCSS Compilation
- Compiles all SCSS files in the `sass/` directory
- Supports both individual files and directory-based themes
- Environment-specific configuration injection
- Source map generation for development
- Compression for production builds

### JavaScript Bundling
- Creates optimized bundles from individual JavaScript files
- Configurable bundle groups (core, admin, torrent, forum, etc.)
- Source map support for development
- Minification for production
- Cache busting with manifest generation

### Hot-Reload Development Server
- **CSS Hot-Reload**: Instantly updates CSS without page refresh
- **JavaScript Reload**: Automatically reloads page when JS changes
- **Template Reload**: Automatically reloads page when templates change
- **WebSocket Communication**: Real-time updates via WebSocket
- **Browser-Sync Integration**: Live development experience
- **Cache Invalidation**: Automatic cache clearing for templates and assets

### File Watching
- Real-time file monitoring using chokidar
- Automatic recompilation on file changes
- Integrated rebuild triggering
- Multi-file type support (SCSS, JS, templates)

## Usage

### Development Server (Recommended)

```bash
# Install dependencies
npm install

# Start development server with hot-reload
npm run dev
# or
npm start

# This will:
# - Build all assets initially
# - Start file watching for automatic rebuilds
# - Start hot-reload server for live updates
# - Provide WebSocket-based hot-reload for CSS
# - Automatically reload pages for JS/template changes
```

### Individual Components

```bash
# Build all assets
npm run assets:build

# Start asset watching only
npm run assets:watch

# Start hot-reload server only
npm run hot-reload

# Clean build artifacts
npm run assets:clean

# Show build statistics
npm run assets:stats
```

### PHP Version

```bash
# Build all assets
php bin/asset-builder.php build

# Build only SCSS
php bin/asset-builder.php scss

# Build only JavaScript
php bin/asset-builder.php js

# Show statistics
php bin/asset-builder.php stats

# Clean artifacts
php bin/asset-builder.php clean
```

### Programmatic Usage (PHP)

```php
use Gazelle\AssetBuilder;

$builder = new AssetBuilder(
    rootDir: '/path/to/project',
    isDevelopment: true,
    config: [
        'SITE_HOST' => 'localhost',
        'SITE_NAME' => 'My Gazelle Site',
        'SITE_URL' => 'http://localhost:7001',
        'STATIC_SERVER' => '/static',
    ]
);

// Build all assets
$success = $builder->buildAll();

// Build only SCSS
$success = $builder->buildScss();

// Build only JavaScript
$success = $builder->buildJavaScript();

// Get build statistics
$stats = $builder->getBuildStats();

// Start file watching (basic implementation)
$builder->startWatching();
```

## Configuration

### Environment Variables

The AssetBuilder uses the following environment variables:

- `NODE_ENV` - Set to 'production' for production builds
- `SITE_HOST` - Site hostname (default: localhost)
- `SITE_NAME` - Site name (default: Gazelle)
- `SITE_URL` - Full site URL (default: http://localhost:7001)
- `STATIC_SERVER` - Static server path (default: /static)

### SCSS Configuration

SCSS files can use the `config()` function to access configuration values:

```scss
.site-logo {
    background-image: url(config('STATIC_SERVER') + '/images/logo.png');
}

.site-name::before {
    content: config('SITE_NAME');
}
```

### JavaScript Bundles

The default bundle configuration includes:

- **core** - Essential functionality (global.js, cookie.js, bbcode.js)
- **admin** - Administrative tools
- **torrent** - Torrent-related functionality
- **forum** - Forum and commenting features
- **user** - User profile and settings
- **browse** - Browsing and search features
- **media** - Media-related integrations

## File Structure

```
project/
├── sass/                          # SCSS source files
│   ├── global.scss               # Global styles
│   ├── theme-name/               # Theme directories
│   │   └── style.scss           # Theme main file
│   └── ...
├── public/static/
│   ├── functions/                # JavaScript source files
│   │   ├── global.js
│   │   ├── torrent.js
│   │   └── ...
│   ├── styles/                   # Compiled CSS output
│   │   ├── global.css
│   │   ├── theme-name/
│   │   │   └── style.css
│   │   └── ...
│   └── bundles/                  # JavaScript bundles
│       ├── core.js
│       ├── admin.js
│       ├── manifest.json         # Cache busting manifest
│       └── ...
├── bin/
│   ├── asset-builder.mjs         # Node.js asset builder
│   └── asset-builder.php         # PHP CLI interface
└── tmp/
    └── config-css.js             # Generated config for SCSS
```

## Hot-Reload Integration

### PHP Integration

The `HotReload` class provides PHP-side integration:

```php
use Gazelle\HotReload;

// Initialize hot-reload (automatically detects development environment)
$hotReload = new HotReload();

// In your templates, add the hot-reload script
echo $hotReload->getScriptTag();

// Or use cache-busted asset URLs
$cssUrl = $hotReload->getAssetUrl('/static/styles/global.css');

// Invalidate caches when needed
$hotReload->invalidateTemplateCache();
$hotReload->invalidateAssetCache();
```

### Twig Integration

Use the provided Twig extension:

```php
// Add to your Twig environment
$twig->addExtension(HotReload::createTwigExtension());
```

Then in templates:

```twig
{# Add hot-reload script (only in development) #}
{{ hot_reload_script() }}

{# Use cache-busted asset URLs #}
<link rel="stylesheet" href="{{ asset_url('/static/styles/global.css') }}">
```

### Manual HTML Integration

Add this script tag to your HTML (development only):

```html
<script src="http://localhost:3001/hot-reload.js" defer></script>
```

## Development Workflow

### Setting Up Development Environment

1. Install Node.js dependencies:
   ```bash
   npm install
   ```

2. Start the development server:
   ```bash
   npm run dev
   ```

3. Open your application at `http://localhost:7001`

4. Make changes to files and see instant updates:
   - **SCSS files**: CSS updates without page refresh
   - **JavaScript files**: Page reloads automatically
   - **Template files**: Page reloads automatically

### Adding New Styles

1. Create or modify SCSS files in the `sass/` directory
2. Use the `config()` function for dynamic values
3. Files are automatically compiled when saved (in watch mode)

### Adding New JavaScript

1. Add JavaScript files to `public/static/functions/`
2. Update bundle configuration in `bin/asset-builder.mjs` if needed
3. Files are automatically bundled when saved (in watch mode)

### Creating New Themes

1. Create a new directory in `sass/` with your theme name
2. Add a `style.scss` file in the theme directory
3. The theme will be automatically compiled to `public/static/styles/theme-name/style.css`

## Production Deployment

For production builds:

1. Set the environment:
   ```bash
   export NODE_ENV=production
   ```

2. Build assets:
   ```bash
   npm run build
   ```

3. Assets will be minified and optimized for production

## Troubleshooting

### Common Issues

1. **"Node modules not found"**
   - Run `npm install` to install dependencies

2. **"SCSS compilation failed"**
   - Check SCSS syntax in your files
   - Verify `config()` function calls use valid keys

3. **"JavaScript bundling failed"**
   - Check JavaScript syntax in source files
   - Verify file paths in bundle configuration

4. **File watching not working**
   - Use the Node.js version for better file watching
   - Check file permissions
   - Restart the watcher if files aren't being detected

### Debug Mode

Enable verbose logging by setting:

```bash
export DEBUG=1
```

### Performance Issues

If builds are slow:

1. Check for large files in the source directories
2. Exclude unnecessary files from compilation
3. Use production mode only when needed
4. Consider using a faster file watcher

## API Reference

### AssetBuilder Class (PHP)

#### Constructor
```php
public function __construct(
    string $rootDir = null,
    bool $isDevelopment = true,
    array $config = []
)
```

#### Methods

- `buildAll(): bool` - Build all assets
- `buildScss(): bool` - Build SCSS files only
- `buildJavaScript(): bool` - Build JavaScript bundles only
- `startWatching(): void` - Start file watching
- `stopWatching(): void` - Stop file watching
- `getBuildStats(): array` - Get build statistics
- `clean(): void` - Clean build artifacts

### AssetBuilder Class (Node.js)

#### Constructor
```javascript
constructor(options = {})
```

#### Methods

- `buildAll(): Promise<boolean>` - Build all assets
- `buildScss(): Promise<boolean>` - Build SCSS files only
- `buildJavaScript(): Promise<boolean>` - Build JavaScript bundles only
- `startWatching(): Promise<void>` - Start file watching
- `stopWatching(): void` - Stop file watching
- `getBuildStats(): object` - Get build statistics
- `clean(): void` - Clean build artifacts

## Contributing

When contributing to the AssetBuilder:

1. Test both PHP and Node.js versions
2. Update documentation for new features
3. Add appropriate error handling
4. Follow the existing code style
5. Test with both development and production configurations