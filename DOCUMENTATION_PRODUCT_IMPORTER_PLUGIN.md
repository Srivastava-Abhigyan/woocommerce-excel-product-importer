# Product-Importer Plugin - Project Structure and Overview

This document provides a detailed overview of the Product-Importer WordPress plugin, its file structure, key components, and their roles.

## Overview

The Product-Importer plugin is designed to import bulk products into WooCommerce by uploading an Excel sheet. It follows a standard WordPress plugin architecture with separation of admin and public functionality, internationalization support, and hook management.

## Project Structure

```
d:/product-importer/
├── product-importer.php
├── uninstall.php
├── README.txt
├── LICENSE.txt
├── admin/
│   ├── class-product-importer-admin.php
│   ├── css/
│   │   └── product-importer-admin.css
│   ├── js/
│   │   └── product-importer-admin.js
│   └── partials/
│       └── product-importer-admin-display.php
├── includes/
│   ├── class-product-importer.php
│   ├── class-product-importer-loader.php
│   ├── class-product-importer-activator.php
│   ├── class-product-importer-deactivator.php
│   ├── class-product-importer-i18n.php
│   └── index.php
├── languages/
│   └── product-importer.pot
├── public/
│   ├── class-product-importer-public.php
│   ├── css/
│   │   └── product-importer-public.css
│   ├── js/
│   │   └── product-importer-public.js
│   └── partials/
│       └── product-importer-public-display.php
└── index.php
```

## Key Files and Their Roles

### Root Directory

- **product-importer.php**: Main plugin bootstrap file. Defines plugin metadata, registers activation and deactivation hooks, includes the core plugin class, and starts the plugin.
- **uninstall.php**: Handles plugin uninstall logic.
- **README.txt** and **LICENSE.txt**: Documentation and license information.

### includes/

- **class-product-importer.php**: Core plugin class. Manages plugin name, version, loads dependencies, sets locale, and defines admin and public hooks. Uses the loader to register hooks.
- **class-product-importer-loader.php**: Manages registration of WordPress actions and filters. Maintains collections of hooks and registers them with WordPress.
- **class-product-importer-activator.php**: Contains code executed on plugin activation.
- **class-product-importer-deactivator.php**: Contains code executed on plugin deactivation.
- **class-product-importer-i18n.php**: Handles internationalization and localization of the plugin.
- **index.php**: Typically a placeholder to prevent direct access.

### admin/

- **class-product-importer-admin.php**: Defines admin-specific functionality. Enqueues admin styles and scripts.
- **css/product-importer-admin.css**: Admin area CSS styles.
- **js/product-importer-admin.js**: Admin area JavaScript.
- **partials/product-importer-admin-display.php**: Admin UI partial templates.

### public/

- **class-product-importer-public.php**: Defines public-facing functionality. Enqueues public styles and scripts.
- **css/product-importer-public.css**: Public area CSS styles.
- **js/product-importer-public.js**: Public area JavaScript.
- **partials/product-importer-public-display.php**: Public UI partial templates.

### languages/

- **product-importer.pot**: Translation template file for internationalization.

## How It Works

1. **Bootstrap**: `product-importer.php` is the entry point. It registers activation/deactivation hooks and loads the core plugin class.
2. **Core Plugin Class**: `includes/class-product-importer.php` loads dependencies, sets locale, and defines hooks for admin and public areas using the loader.
3. **Hook Management**: `includes/class-product-importer-loader.php` manages all WordPress actions and filters, registering them when the plugin runs.
4. **Admin and Public Functionality**: Separate classes handle admin and public hooks, mainly enqueuing CSS and JS assets for their respective areas.
5. **Activation/Deactivation**: Specific classes handle setup and cleanup tasks during plugin activation and deactivation.
6. **Internationalization**: The plugin supports localization through the i18n class and language files.

## Summary

The Product-Importer plugin is well-structured following WordPress best practices, with clear separation of concerns between admin and public functionality, centralized hook management, and support for internationalization. The plugin assets are organized in dedicated directories, and activation/deactivation logic is encapsulated in separate classes.

This structure facilitates maintainability, extensibility, and clarity in the plugin's operation.
