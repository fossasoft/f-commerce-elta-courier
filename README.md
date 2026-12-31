<p align="center">
  <picture>
    <source media="(prefers-reduced-motion: reduce) and (prefers-color-scheme: dark)" srcset=".github/assets/loop-dark-still.webp">
    <source media="(prefers-reduced-motion: reduce)" srcset=".github/assets/loop-light-still.webp">
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/loop-dark.webp">
    <img src=".github/assets/loop-light.webp" alt="Looping 3D animation: a delivery van full of parcels drives on" width="480">
  </picture>
</p>

<h1 align="center">ELTA Courier for f-commerce</h1>

<p align="center">Make ELTA Courier vouchers from your orders and print their labels.</p>

<p align="center">
  <a href="https://github.com/fossasoft/f-commerce-elta-courier/releases/latest"><img src="https://img.shields.io/github/v/release/fossasoft/f-commerce-elta-courier?style=flat-square&label=release&color=171717&labelColor=52525b" alt="Latest release"></a>
  <a href="https://f-commerce.io"><img src="https://img.shields.io/badge/f--commerce-2.8.0%20or%20newer-171717?style=flat-square&labelColor=52525b" alt="f-commerce: 2.8.0 or newer"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/licence-GPL--3.0-171717?style=flat-square&labelColor=52525b" alt="licence: GPL-3.0"></a>
</p>

<p align="center">
  <a href="https://f-commerce.io">f-commerce.io</a> ·
  <a href="https://docs.f-commerce.io/extensions">Documentation</a> ·
  <a href="https://github.com/fossasoft/f-commerce-elta-courier/releases/latest">Download</a> ·
  <a href="https://github.com/fossasoft/f-commerce-elta-courier/issues">Report a problem</a> ·
  <a href="https://fossasoft.com">Fossasoft</a>
</p>

```sh
php fc package github https://github.com/fossasoft/f-commerce-elta-courier
php fc extension install other elta_courier
```

## What it does

| | |
|---|---|
| **From the order** | An ELTA Courier tab with the address, weight and cash on delivery filled in. One press creates the voucher. |
| **Labels** | Print the label of each voucher |
| **Tell the customer** | Change the order status and email the tracking number |
| **Extras** | More parcels, insurance and delivery notes |
| **Without an order** | Vouchers for anything else you send |
| **Languages** | English and Greek |

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/settings-dark.webp">
    <img src=".github/assets/settings-light.webp" alt="The settings page of ELTA Courier in the f-commerce admin" width="760">
  </picture>
</p>

## How it works

1. Open an order and choose the **ELTA Courier** tab.
2. Check the details and press **Create voucher**. ELTA answers with the voucher number.
3. Print the label. The customer gets the tracking number, if you ticked it.

## What you need

- f-commerce 2.8.0 or newer
- The web service credentials that ELTA Courier gives to its business customers: user code, password and customer code
- A shipping method for the checkout. This extension does not add one: use a built-in method and [shipping rules](https://docs.f-commerce.io/extensions).

## Install

**In the admin**

1. Open **Extensions > Installer > Add from GitHub** and paste:

   ```text
   https://github.com/fossasoft/f-commerce-elta-courier
   ```

2. Open **Extensions > Extensions > Other**, press **Install** beside ELTA Courier and then **Edit**.

**Over SSH**, in the shop's folder, run the commands at the top of this page.

**From a file:** download `elta_courier.fcmod.zip` from the [latest release](https://github.com/fossasoft/f-commerce-elta-courier/releases/latest) and upload it in **Extensions > Installer**. Keep the file name: it is the extension's code.

## Set up

Fill in the credentials, turn **Status** on and save. ELTA has no separate test address: **every voucher is real**. Make the first one for yourself, and cancel it at ELTA if you do not send it.

| Setting | |
|---|---|
| Weight | For orders whose products have no weight. ELTA takes 0.5 kg or more. |
| Paid on delivery | Payment methods that fill in cash on delivery with the order's total, in euro |
| Order status, Email the customer | Filled in on the order page; you can change them for each voucher |

The saved password is never shown again. Leave it empty to keep it.

Other user groups need access to `extension/elta_courier/other/elta_courier` in System > Users > User Groups: "access" to see and print, "modify" to create. Changing the order status also needs "modify" on `sale/order`.

## Good to know

- It was tested against a stand-in of ELTA's service, not with a real account yet. Check your first voucher with ELTA.
- When ELTA gives no clear answer (a timeout, for example), the voucher shows as **Not confirmed**. Look for it at ELTA before you make another one.
- The bin takes a voucher off the shop's list only. **Cancel it at ELTA yourself.**
- Requests are kept 4 seconds apart, so many labels take a while.
- Labels are not stored in the shop. Each print asks ELTA for the PDF.
- The weight is the sum of the products' weights, without weights added by options.
- Only addresses in Greece.

## Update

**Extensions > Installer > Check** looks for a new release here, then press **Update**. Your settings stay. To update by itself, turn on **Automatic updates** for the package and schedule this from the shop's folder:

```sh
php fc package auto-update
```

## Remove

Uninstall it in Extensions > Other, then in Extensions > Installer. The table with your vouchers (`elta_voucher`, after your table prefix) stays.

## For developers

`./build.sh` writes `dist/elta_courier.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release. `tests/stub.php` stands in for ELTA on a development shop.

How extensions are made: [docs.f-commerce.io/extensions](https://docs.f-commerce.io/extensions).

## More for your shop

| | |
|---|---|
| Payments | [Piraeus Bank](https://github.com/fossasoft/f-commerce-piraeus-bank) · [myPOS](https://github.com/fossasoft/f-commerce-mypos) |
| Couriers | [ACS Courier](https://github.com/fossasoft/f-commerce-acs-courier) |
| Marketplaces and feeds | [Skroutz](https://github.com/fossasoft/f-commerce-skroutz) · [BestPrice](https://github.com/fossasoft/f-commerce-bestprice) · [Product Feeds](https://github.com/fossasoft/f-commerce-product-feeds) |
| Analytics and ads | [Google Analytics and Ads](https://github.com/fossasoft/f-commerce-google) · [Meta Pixel](https://github.com/fossasoft/f-commerce-meta) · [TikTok Pixel](https://github.com/fossasoft/f-commerce-tiktok) |
| Search | [Smart Search](https://github.com/fossasoft/f-commerce-smart-search) |
| Alerts | [Telegram Alerts](https://github.com/fossasoft/f-commerce-telegram) |
| Languages | [Greek language pack](https://github.com/fossasoft/f-commerce-greek) |

The extensions that come with the shop are in the [catalog](https://f-commerce.io/marketplace).

## Licence

[GNU GPL version 3](LICENSE.md). This extension is made by Fossasoft. ELTA Courier did not make it and does not support it.

---

<p align="center">
  Made by <a href="https://fossasoft.com">Fossasoft</a> for <a href="https://f-commerce.io">f-commerce</a>, the free, open source shop you host yourself.<br>
  <a href="https://github.com/fossasoft/f-commerce">Source code</a> · <a href="https://docs.f-commerce.io">Documentation</a> · <a href="https://demo.f-commerce.io">Live demo</a> · <a href="https://discord.gg/4hR8AMYH6">Discord</a>
</p>
