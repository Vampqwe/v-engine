# Changelog

Notable changes are documented here. The release version and date are to be set
when the first release is cut.

## Unreleased

### Added

- Static-site routing from `routes.json` and `route_aliases.json`, with a CLI
  command to generate sitemap and robots files.
- Events and queue modules, including synchronous and asynchronous listeners.
- Admin dashboard statistics, allowlisted console commands, and a static-page
  editor with source and visual editing modes.
- Database migration, cache cleanup, rate-limit cleanup, asset publication,
  and static SEO generation commands.

### Changed

- Admin routes are available only in `ENGINE_MODE=default`; static mode does
  not load PHP application route registrars.
- Composer dependencies are resolved against the minimum supported PHP version
  (8.2) to keep clean installs compatible with the documented runtime range.

### Fixed

- File-cache temporary-path validation and replacement now handle Windows path
  formats and existing cache entries.
- Failover journal recovery can restore entries from a backup left by an
  interrupted replacement.
- Redis readiness checks use an interface that can be tested without mocking
  the final Redis client class.
