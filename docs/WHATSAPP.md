# Setting up WhatsApp with Meta

The site sends codes, tickets and reminders through Meta's official WhatsApp Business Cloud API. Until this is set up, keep `OTP_CHANNEL=log` (development) or use `OTP_CHANNEL=email`.

**Start with steps 1 to 5.** Business verification and template review are done by Meta and can take days. The rest takes about half an hour.

Meta renames its menus from time to time, so labels may differ slightly from the ones here.

## 1. Business account and verification

1. Go to <https://business.facebook.com> and create a business portfolio for the hotel, or use the one it already has.
2. In **Settings > Security Center**, start **business verification**. You need the business's legal name, address, phone number, website, and a registration document.

The account should belong to the hotel, because guests will see its name.

## 2. Developer app

1. Go to <https://developers.facebook.com/apps> and choose **Create app**.
2. Choose the WhatsApp use case (or the **Business** type, then add the **WhatsApp** product) and connect it to the business portfolio.

## 3. Phone number

1. In the app, open **WhatsApp > API Setup** and add a phone number.
2. Confirm it with the code Meta sends by SMS or call.
3. Set the display name, for example `MaRadha Colombo`. Meta reviews this too.

**Use a number that isn't active in the WhatsApp or WhatsApp Business app.** Connecting the hotel's chat number (+94 70 654 3223) could stop staff using it in the app. A new SIM is safest.

Copy the **Phone number ID** and the **WhatsApp Business Account ID** from this page.

## 4. Payment method

In **WhatsApp Manager**, add a payment method. Meta charges for template messages, and the price depends on the category (authentication or utility) and the guest's country. Check the current rates for Sri Lanka and your main guest countries at <https://developers.facebook.com/docs/whatsapp/pricing>.

Expect at least three messages per booking: a booking code, the ticket, and a gate code.

## 5. Message templates

In **WhatsApp Manager > Message templates**, create these six in **English** (`en`). The names must match exactly.

### `maradha_otp` and `maradha_gate_otp`

Create two templates with the same settings:

- Category: **Authentication**
- Code delivery: **Copy code**
- Add security recommendation: **on**
- Add expiry time: **10 minutes** for `maradha_otp`, **5 minutes** for `maradha_gate_otp`

Meta writes the text of authentication templates itself, so it can't be changed. Guests see something like "123456 is your verification code. For your security, do not share this code."

### `ticket_confirmation`

- Category: **Utility**
- Header: **Media > Document** (upload any sample PDF)
- Body:

  ```
  Hi {{1}}, your booking for the Christmas Party at Sky Yard, MaRadha Colombo is confirmed.

  Date: {{2}}
  Reference: {{3}}

  Your ticket is attached. Please show it at the gate, and bring the phone with this WhatsApp number. We'll send it a code when you arrive.
  ```

- Samples: `Nimal Perera`, `Thursday 24 December 2026, 6:00 PM`, `MRX26-7KQ4-P9ZD`
- Button: **Visit website**, text `Download ticket`, type **Dynamic**, URL `https://YOUR-DOMAIN/tickets/{{1}}`, sample `https://YOUR-DOMAIN/tickets/sample`

Use your real domain. Changing it later means a new review.

### `event_reminder`

- Category: **Utility**
- Body:

  ```
  Hi {{1}}, a reminder that the Christmas Party at Sky Yard, MaRadha Colombo starts {{2}}.

  Your reference is {{3}}. Please have your ticket ready, and bring the phone with this WhatsApp number.
  ```

- Samples: `Nimal Perera`, `tomorrow at 6:00 PM`, `MRX26-7KQ4-P9ZD`

### `new_year_ticket_confirmation` and `new_year_event_reminder`

The same two templates again for the New Year party. Copy `ticket_confirmation` (with its document header and its button) and `event_reminder`, and write **New Year Party** where they say Christmas Party. Use a sample reference that starts with `MRN27`.

Without them, New Year tickets and reminders don't go out on WhatsApp. They still go by email.

Meta may move a template to the Marketing category if it reads like promotion. If that happens, edit the text to be plainer and submit it again.

## 6. Permanent access token

The token on the API Setup page stops working after about a day. For a permanent one:

1. In **Business settings > Users > System users**, add a system user with the **Admin** role.
2. Choose **Assign assets**, and give it full control of the app and the WhatsApp account.
3. Choose **Generate new token**, pick the app, set it to never expire, and tick `whatsapp_business_messaging` and `whatsapp_business_management`.

Anyone with this token can send messages as the hotel. Keep it only in the server's `.env`.

## 7. Server settings

```
OTP_CHANNEL=whatsapp
WHATSAPP_PHONE_NUMBER_ID=      # step 3
WHATSAPP_BUSINESS_ACCOUNT_ID=  # step 3
WHATSAPP_ACCESS_TOKEN=         # step 6
WHATSAPP_APP_SECRET=           # the app's Settings > Basic
WHATSAPP_WEBHOOK_VERIFY_TOKEN= # any long random text you make up
```

Then run `php artisan config:cache` and `php artisan queue:restart`.

## 8. Webhook

The webhook tells the site whether a message was delivered. The site must already be online with HTTPS.

1. In the app, open **WhatsApp > Configuration**.
2. Callback URL: `https://YOUR-DOMAIN/webhooks/whatsapp`
3. Verify token: the text you used for `WHATSAPP_WEBHOOK_VERIFY_TOKEN`
4. Choose **Verify and save**, then subscribe to the **messages** field.

## 9. Go live

1. Switch the app from **Development** to **Live**.
2. Check your messaging limit in **WhatsApp Manager**. New accounts can only message a limited number of people per day.
3. Make a test booking with your own phone.

## If messages don't arrive

Look at the `status`, `error_code` and `error_message` columns of the `whatsapp_messages` table.

| Code | Meaning |
|---|---|
| `config` | The phone number ID or access token is missing from `.env` |
| 190 | The access token is wrong or has expired |
| 131026 | The number can't receive it, usually because it isn't on WhatsApp |
| 132001 | The template name or language doesn't match, or it isn't approved yet |
| 132015 | Meta paused the template because of low quality |

If messages stay `queued`, the queue worker isn't running.
