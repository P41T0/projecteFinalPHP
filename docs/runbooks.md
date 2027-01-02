# Production runbooks

## Redis unavailable

1. Stop queue-worker rollout and keep MySQL running.
2. Confirm whether cache, session, or queue Redis databases failed.
3. Restore the Redis service or reconnect to the managed Redis endpoint.
4. Recreate Redis-backed sessions if the Redis volume was lost.
5. Reconcile queue backlog and restart workers only after Redis is healthy.

MySQL remains the source of truth for inventory and confirmed orders. Redis
cache loss or session loss must not trigger database rollback.

## MySQL unavailable or migration failure

1. Stop application rollout and drain queue workers.
2. Back up the current database if the instance remains writable.
3. Restore the latest verified backup or repair the database.
4. Run `php artisan migrate:status` with migration credentials.
5. Apply only forward migrations after confirming the application version.
6. Restore traffic only after health and readiness checks pass.

Never mix old and new application versions against a migration in progress.
Use migration credentials only for the migration service.

## Queue backlog

1. Inspect Redis database 3 and the queue worker logs.
2. Pause application traffic only if duplicate job execution is possible.
3. Restart workers and verify processing against a small test queue.
4. Scale worker replicas or tune `--sleep` only after checking MySQL
   and Redis capacity.

## Upload failure

1. Check the `uploads` volume and free space.
2. Verify the public disk configuration and generated image file names.
3. Restore replaced files from backup if transaction cleanup deleted the
   wrong asset.
4. Recreate the storage link or public origin if HTTP returns 404.

## Certificate or trusted-host failure

1. Verify `APP_URL` matches the external HTTPS origin.
2. Configure `TRUSTED_PROXIES` only for the reverse-proxy network.
3. Verify Nginx and PHP-FPM forward the original host and HTTPS state.
4. Reject unknown hosts through Laravel trusted-host middleware.
