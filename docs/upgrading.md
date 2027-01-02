# Migration and upgrade notes

This document records non-trivial schema and data migrations. Keep these notes for deployments upgrading from older versions and for recovery planning; check each installation's migration status to see what remains to run.

Before deploying a future release, back up the database and follow the release's migration instructions. Check migration status before running migrations or rollbacks. Laravel can roll back an entire migration batch, and restoring a verified backup may be the only safe recovery for irreversible data changes.

## Application identifiers

Application entities, pivots, and passkeys use UUIDv7 identifiers. The migrations replaced older identifiers, including numeric passkey IDs, and updated application relationships; existing UUIDv7 IDs remained unchanged. Laravel's internal queue, session, and migration IDs retain their framework formats.

The migration required a restorable database backup, stable `APP_KEY` and `PASSKEYS_USER_HANDLE_SECRET` values, and stopped application instances and queue workers. Persisted jobs, links, and external references containing changed IDs needed to be processed or updated. Conversion supports MySQL and SQLite; other database drivers fail if conversion is needed. MySQL temporarily disables foreign-key checks, so concurrent writes are unsafe.

For users with passkeys, the migration preserved the existing WebAuthn user handle from a stored credential. Invalid or missing credential handles caused the migration to fail rather than silently replacing them. Database sessions belonging to users whose IDs changed were deleted, so those users had to sign in again when using database sessions.

The identifier conversion is irreversible: restore a backup to recover old IDs. Rollback refuses to remove preserved passkey user handles while any remain. Identifier updates are transactional, although schema changes may already have been applied if a migration failed.

## Store schema names

The store schema migration renamed the application tables and columns to English without replacing their data. Existing migration filenames remain unchanged. Store URLs, route names, and form field names are English; previous Catalan URLs and form field names are no longer supported. Update bookmarks, external links, integrations, and code that refers to the renamed routes, form fields, model relationships, models, or views. The [architecture guide](architecture.md#data-and-relationships) lists the routes and database name changes.

The migration required a restorable database backup, draining or replacing queued jobs and other persisted payloads that referred to old model class names, and stopping all application instances and workers. Old and new application versions must not run against the same database during the transition.

Schema renames may fail partway through, and MySQL schema changes are not transactional. If that happens, restore the backup before retrying. To roll back, back up first, stop the application and workers, and roll back the schema migration together with the application version. Laravel's default rollback reverts the entire last migration batch, which may include earlier migrations that drop tables; verify migration status and the recovery plan first.

## Order prices and account deletion

The order-price migration converted catalog prices from floating point to two-decimal `DECIMAL`, recorded a unit price for each confirmed order line, prevented duplicate lines, and allowed retained orders to be detached when their user is deleted. Prices already lost to floating-point rounding cannot be recovered. Existing confirmed lines received the **catalog price at migration time**, not their unavailable historical price; open carts continue using current prices until confirmation.

Before that migration, the database needed a verified backup, application instances and workers needed to stop, and any order with duplicate product lines or user with multiple open carts needed manual review and reconciliation. MySQL schema changes are not transactional: if a later step fails, restore the backup before retrying. Old and new application versions must not run together.

Rollback refuses to discard saved unit prices or orders detached from deleted users; restoring a backup is required in those cases. Laravel may roll back an entire migration batch, so inspect migration status and plan recovery before running a rollback.

Deleting an account removes the user, passkeys, existing password-reset tokens, and database sessions, while retaining orders without the user ID. Other session backends lose access when they next resolve the deleted user. Orders, backups, logs, or requests already in progress may still contain personal information; this is not a guarantee of legal anonymization.

## Order collection tracking

The collection migration added a nullable collection timestamp. All previously confirmed orders were initially considered pending collection, including orders collected before this feature; administrators needed to reconcile those orders. Open carts are not pending collections. Customers can review their confirmed orders and collection status; administrators can mark pending orders as collected. Order lists display when the cart was created, not when it was confirmed.

Rollback refuses to remove the collection column once a collection has been recorded; restore a backup if that information must be recovered. Check migration batches before any rollback, as other migrations in the batch may also be reverted.

## Hidden-product cart cleanup

The migration permanently removed hidden products and products in hidden sections from open carts, without changing confirmed orders. Hiding a product or section and moving a product to a hidden section also remove affected open-cart lines. Publishing it again does not restore those lines.

The cleanup cannot be reversed; its rollback deliberately fails, and recovering removed lines requires restoring a backup. Do not mix application versions during deployment: an older instance can add hidden products back to a cart. Check migration batches before any rollback.

## Query and inventory indexes

The forward migration adds an order-history index and a unique inventory pair on
`store_id` and `product_id`. It checks for duplicate inventory rows and refuses
to apply the constraint if duplicates exist. Resolve those duplicates before
retrying migration; the migration is reversible and does not change inventory
values. Back up the database before applying or rolling back it as part of a
deployment batch.

## Nonnegative data constraints

The migrations replace negative product prices, store inventory quantities,
order-line quantities, and saved order-line prices with zero in the existing
tables. This includes confirmed order lines and can change historical totals.
Null saved prices and nonnegative values are preserved. Back up the database
and stop application instances and workers before migrating; restoring the
backup is the only way to recover the original negative values. A follow-up
migration also performs the cleanup on installations that already ran the
original migration.

MySQL and MariaDB additionally receive `CHECK` constraints for these columns.
SQLite skips the physical checks; application validation remains shared.
MySQL schema changes are not transactional; the constraint migration can be
retried after a partial failure. Rolling it back removes the checks but does not
restore normalized data.

## Inventory index rollback

Rolling back the inventory uniqueness migration requires MySQL foreign keys to
retain supporting indexes on `store_id` and `product_id`. The rollback creates
those indexes before dropping `store_inventory_store_product_unique`. Verify
the migration and foreign-key indexes on a disposable MySQL database before
rolling back an existing installation.

## Product image galleries

The `2027_01_03_000000_create_product_images_table` migration creates
`product_images`, copies each existing `products.image` value into it as the
main image (reusing an existing resized AVIF or WebP copy), and drops the
`image` column. Back up the database before migrating and stop queue workers so
that queued image jobs from the previous release do not run against the new
schema. Rolling back is refused while any product has more than one image,
because the old column can only hold one.

Migration filenames are historical identifiers: do not rename this file after
it has been deployed. A future-dated filename remains valid for migration
ordering and does not change the deployment backup or rollback precautions.

Product forms now submit `images[]`, `remove_images[]`, and
`image_positions[<image id>]` instead of `image`; update external clients. The
application image raises PHP's `post_max_size` and Nginx's
`client_max_body_size` to 12 MiB, so rebuild both images together.
