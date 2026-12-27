# Modern Artist Profiles

An open-source WordPress plugin for building artist profiles, artwork portfolios, and multi-artist storefronts with WooCommerce.

> **Development status: Work in progress**
>
> This project is undergoing redevelopment. The current source contains experimental and incomplete functionality, known security issues, and compatibility limitations. It is not ready for production use. No stable release is currently available.

## Overview

Modern Artist Profiles began as a custom solution for an art studio that needed to showcase multiple artists and sell their artworks through a shared WooCommerce storefront.

The goal is to develop it into a flexible, independent plugin for galleries, creative studios, artist collectives, and online art marketplaces. Each artist can have an individual identity within a shared website rather than requiring a separate storefront.

## Current Implementation

The existing codebase includes the foundations for:

- Individual artist profiles with biographies, profile images, and social links.
- Artist directory and profile shortcodes.
- A dedicated artist user role and restricted management interfaces.
- WooCommerce product association with individual artists.
- Artwork-specific metadata and product management.
- Artist dashboards, order visibility, and sales reporting.
- Commission calculation logic.
- Custom templates, responsive layouts, and extensible CSS styling.

Some of these features require further development, security review, and integration testing before they can be considered reliable.

## Roadmap

- Refactor the plugin into a maintainable, modular architecture.
- Strengthen authorization, input validation, and data privacy.
- Improve artist onboarding, profile management, and dashboard experience.
- Modernize WooCommerce integration, including HPOS compatibility.
- Improve order attribution, commission calculations, and artist-specific sales reporting.
- Explore multi-artist marketplace workflows and payout management.
- Improve accessibility, localization, and responsive design.
- Add automated tests, developer documentation, and a reproducible testing environment.
- Prepare the first stable public release.

## Technology Stack

- WordPress Plugin API
- WooCommerce
- PHP
- JavaScript / jQuery
- HTML and CSS
- AJAX and WordPress shortcodes

## Development and Testing

This repository is intended for development and evaluation only. Use a disposable local WordPress environment, with WooCommerce and synthetic artist, product, and order data. Do not activate the current code on a production website.

Supported WordPress, WooCommerce, and PHP versions will be documented after compatibility testing.

## Contributing

Bug reports, feature suggestions, and discussions are welcome. Please do not include customer data, credentials, or other sensitive information in issues or pull requests. Report potential security vulnerabilities privately rather than including exploit details in public issues.

## License

GPL-2.0-or-later. See the [license terms](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html) for details.

## Author

Designed and developed by [Mehdi Mansouri](https://mehdimansouri.dev/).

GitHub: [meacodes](https://github.com/meacodes)
