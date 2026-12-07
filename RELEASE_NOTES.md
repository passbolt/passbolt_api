Release song: https://www.youtube.com/watch?v=XXgd6JzIDSQ

## [5.19.0-rc.2] - 2026-12-07
### Added
- PB-39524 Display a warning in the healthcheck if emails are stuck in the queue
- PB-55614 Add the v5-passkey resource type
- PB-56162 Add healthcheck to inform if the SCIM admin user is deleted
- PB-56381 Add an environment variable to extend the action log deny list
- PB-56872 Add feature flag `passkeyResourceTypes`

### Fixed
- PB-55089 Fix admin setup complete email showing the wrong origin for users created through LDAP, SCIM or SSO
- PB-55286 Improve memory consumption of datacheck command on large tables
- PB-55812 Stop counting all folders relations to compute the personal property
- PB-55847 Fix shared v5 tag can be saved with a personal key type
- PB-55891 Fix "Calling behavior methods on the table instance is deprecated" warnings
- PB-56002 Fix entity action logs losing rows when paginated
- PB-56619 SCIM settings cannot be saved if scim user id is broken
- PB-56666 Speed up the secret revisions of a resource endpoint on large organizations

### Security
- PB-56228 Update dependency phpseclib/phpseclib to 3.0.59
- PB-56230 Update web-auth/webauthn-lib to v5.3.13
- PB-56997 Bump symfony/serializer package to v7.4.24 (CVE-2026-133752)

### Maintenance
- PB-55435 Add code coverage on register and recover token concurrent consumption
- PB-55787 Refactor UsersDeleteController to use services for business logic
- PB-55788 Add unit tests for SsoSettingsGoogleDataForm
- PB-55826 Move the passkey resource types flag to a feature plugin
- PB-55890 Refactor FoldersRelationsMoveController to use form for request data validation
- PB-56267 Integrate Keycloak to ddev
- PB-56439 Fix failing test GroupsIndexControllerTest::testGroupsIndexContainSuccess
- PB-56533 Update cakephp/cakephp to v5.4.5
- PB-56575 Bring the email queue code in-house
- PB-56662 Move the secret revisions of a resource endpoint logic to a service
- Renovate: Update dependency composer/composer to v2.11.2
- Renovate: Update dependency firebase/php-jwt to v7.2.2
- Renovate: Update dependency spomky-labs/otphp to v11.5.1
- PB-57108 Bump styleguide to v5.19.0
