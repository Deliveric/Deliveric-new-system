# Deploy on Render (services created one by one, no Blueprint)

Keep both services in the same project environment and region.

1. **New → Project**, name `Deliveric`, environment `Production`.
2. **New → Postgres** in that environment. Name `deliveric-db`. When it is ready, copy its **Internal Database URL**.
3. **New → Web Service** in that environment: repo `Deliveric/Deliveric-new-system`, branch `main`, language **Docker**.
   Leave Root Directory, build and Docker Command empty. Health Check Path: `/up`.
4. Environment variables:

| Key | Value |
|---|---|
| `APP_KEY` | press **Generate** |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | the Internal Database URL |
| `ADMIN_EMAIL` | your login email |
| `ADMIN_PASSWORD` | a strong password, set only in Render |
| `APP_URL` | the service address, `https://….onrender.com` |

On every start the app runs the migrations. The first start on an empty database also creates the roles,
warehouses, starter areas and the admin user.

A second environment (for testing) is the same steps with its own database, web service and `APP_KEY`.
