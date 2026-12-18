# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed
- Respect double opt-in for new subscriptions and public list duplicates. Never preconfirm a new address.
- Add existing subscribers to the selected list without replacing their profile or other memberships.
- Handle duplicates outside the API account's list scope using a verified public list. Check for opt-outs before sending a public request.
- Report failed lookups and unsuccessful membership requests to Forminator.

## [1.0.0] - 2026-02-01

### Added
- Initial release
- Native Forminator integration
- Global settings wizard (URL, API username, API token)
- Per-form settings (list selection, email field mapping, name field mapping)
- Automatic subscriber creation on form submission
- Support for existing subscribers (adds to new lists without duplicating)
- Custom isotipo icon for Forminator UI
- Connection test during setup
- Disconnect functionality

### Technical
- Extends `Forminator_Integration` class
- Implements `Forminator_Integration_Form_Settings` for per-form config
- Implements `Forminator_Integration_Form_Hooks` for form submission handling
- Uses Listmonk REST API v1
