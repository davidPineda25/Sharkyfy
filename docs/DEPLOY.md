# Publish a free demo

The whole store runs on one address with two free accounts, and none of them asks for a card:

| Part | Service | Plan |
|---|---|---|
| Storefront and API | [Vercel](https://vercel.com) | Hobby |
| MySQL database | [TiDB Cloud](https://tidbcloud.com) | Starter |

`vercel.json` describes both services: the storefront as static files, and the API as the container of
`Backend/laravel/Dockerfile`. Services and containers are in beta at Vercel.

## 1. Database

1. Sign in to TiDB Cloud with GitHub or Google and create a **Starter** instance. Choose N. Virginia (us-east-1), next to the
   default region of Vercel.
2. Press **Connect**, generate a password and keep the window open.

## 2. Settings

From the root of the project:

```
node scripts/start.mjs --publish
```

It creates `Backend/laravel/.env.demo` with new keys and a private password for the demo accounts, and copies the mailbox of
`Backend/laravel/.env`. Git ignores the file. Fill in the values of the **Connect** window:

```
DB_HOST=gateway01.us-east-1.prod.aws.tidbcloud.com
DB_USERNAME=prefix.root
DB_PASSWORD=
```

`DB_DATABASE` keeps the value `sharkyfy`. The store creates that database in step 4.

## 3. Vercel

1. Sign in with GitHub, choose **Add New > Project** and import the repository.
2. Leave the root directory as it is, at the top of the repository. If a framework preset is asked for, choose **Services**.
3. Open **Environment Variables** and paste the whole content of `Backend/laravel/.env.demo`.
4. Press **Deploy**.

The store opens without products until the next step.

## 4. Products and accounts

With the address that Vercel gives:

```
node scripts/start.mjs --publish https://the-address.vercel.app
```

It creates the tables and loads the demo data. It can be repeated: what already exists is kept. It is needed again after an
update that changes the database.

`STORE_DEMO_PASSWORD`, in `.env.demo`, is the password of `admin@sharkyfy.test` and the other demo accounts. Visitors register
their own account.

## What is different from a local copy

- Each push to `main` publishes the new version.
- The first visit after some minutes without use takes longer, because the API stops while nobody uses it.
- New product photos are refused, because the host does not keep files. They need `MEDIA_DISK=s3` and
  `STORE_KEEPS_UPLOADS=true`.
- Unpaid orders are released once a day, the most that the free plan allows.
- Payments are simulated. The Hobby plan does not allow commercial use, so a store that sells needs a paid plan and the steps
  of [Going to production](../README.md#going-to-production).

## If something fails

| Message | Solution |
|---|---|
| `The store answered 401` | `CRON_SECRET` is missing in Vercel, or is not the one of `.env.demo`. Correct it and deploy again |
| `The store answered 500` | It shows the reason. It is usually a `DB_` value. Correct it in Vercel and deploy again |
| The page asks for a Vercel account | Use the production address, or turn off **Settings > Deployment Protection** |

Variables changed in Vercel only take effect in the next deployment.
