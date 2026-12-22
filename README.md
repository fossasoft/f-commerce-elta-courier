# ELTA Courier for f-commerce

Makes ELTA Courier vouchers from orders. It does not add a shipping method or prices to the checkout: use one of the built-in shipping methods and the shipping rules for that.

- **Order page**: an ELTA Courier tab with the address, weight and cash on delivery filled in. One press creates the voucher, then you print its label. It can change the order status and email the customer the tracking number.
- **Vouchers without an order**
- More parcels, insurance and delivery notes
- English and Greek

Needs f-commerce 2.8.0 or newer, and the web service credentials that ELTA Courier gives to its business customers: user code, password and customer code.

## Install

In the admin, open **Extensions > Installer > Add from GitHub** and paste `https://github.com/fossasoft/f-commerce-elta-courier`. Then open **Extensions > Extensions > Other**, press **Install** beside ELTA Courier and then **Edit**.

Or over SSH, in the shop's folder:

```sh
php fc package github https://github.com/fossasoft/f-commerce-elta-courier
php fc extension install other elta_courier
```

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

- When ELTA gives no clear answer (a timeout, for example), the voucher shows as **Not confirmed**. Look for it at ELTA before you make another one.
- The bin takes a voucher off the shop's list only. **Cancel it at ELTA yourself.**
- Requests are kept 4 seconds apart, so many labels take a while.
- Labels are not stored in the shop. Each print asks ELTA for the PDF.
- The weight is the sum of the products' weights, without weights added by options.
- Only addresses in Greece.

## Remove

Uninstall it in Extensions > Other, then in Extensions > Installer. The table with your vouchers (`elta_voucher`, after your table prefix) stays.

## Build

`./build.sh` writes `dist/elta_courier.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release. `tests/stub.php` stands in for ELTA on a development shop.

This extension is made by Fossasoft. ELTA Courier did not make it and does not support it.
