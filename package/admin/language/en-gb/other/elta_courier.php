<?php
// Heading
$_['heading_title'] = 'ELTA Courier';

// Text
$_['text_extension']      = 'Extensions';
$_['text_success']        = 'Success: You have modified the ELTA Courier settings!';
$_['text_settings']       = 'Settings';
$_['text_vouchers']       = 'Vouchers';
$_['text_defaults']       = 'Defaults';
$_['text_saved']          = 'Saved. Leave empty to keep it.';
$_['text_no_change']      = '-- Keep the current status --';
$_['text_new_voucher']    = 'New voucher';
$_['text_new_custom']     = 'New voucher without an order';
$_['text_list']           = 'Vouchers';
$_['text_none']           = 'No vouchers yet.';
$_['text_not_ready']      = 'The ELTA credentials are not complete.';
$_['text_open_settings']  = 'Open the settings';
$_['text_unconfirmed']    = 'Not confirmed: look for it at ELTA';
$_['text_created']        = 'Voucher %s was created.';
$_['text_removed']        = 'The voucher was taken off the list.';
$_['text_again']          = 'This order already has a voucher, or one that was not confirmed. Create another one?';
$_['text_remove_confirm'] = 'Take this voucher off the list? This does not cancel it at ELTA.';
$_['text_after']          = 'After the voucher is created';
$_['text_customer']       = 'Email the customer the tracking number';
$_['text_failed']         = 'The shop did not answer. Reload the page and check the list of vouchers before you try again.';
$_['text_comment']        = "Your parcel is on its way with ELTA Courier.\nVoucher: %s\nTrack it: %s";
$_['text_kind_parcel']    = 'Parcel';
$_['text_kind_return']    = 'Return';
$_['text_kind_money']     = 'Cash on delivery';

// Column
$_['column_voucher']   = 'Voucher';
$_['column_order']     = 'Order';
$_['column_recipient'] = 'Recipient';
$_['column_cod']       = 'Cash on delivery';
$_['column_date']      = 'Created';
$_['column_action']    = 'Action';

// Entry
$_['entry_default_weight'] = 'Weight (kg)';
$_['entry_cod_payments']   = 'Paid on delivery';
$_['entry_order_status']   = 'Order status';
$_['entry_notify']         = 'Email the customer';
$_['entry_status']         = 'Status';
$_['entry_name']           = 'Name';
$_['entry_company']        = 'Company';
$_['entry_address']        = 'Address';
$_['entry_zipcode']        = 'Postcode';
$_['entry_region']         = 'City or area';
$_['entry_phone']          = 'Phone';
$_['entry_quantity']       = 'Parcels';
$_['entry_weight']         = 'Weight (kg)';
$_['entry_insurance']      = 'Insurance (€)';
$_['entry_cod']            = 'Cash on delivery';
$_['entry_cod_amount']     = 'Amount (€)';
$_['entry_notes']          = 'Delivery notes';
$_['entry_reference']      = 'Reference';
$_['entry_user_code']      = 'User code';
$_['entry_user_pass']      = 'Password';
$_['entry_apost_code']     = 'Customer code';
$_['entry_apost_sub_code'] = 'Sub-code';
$_['entry_phone_2']        = 'Second phone';

// Help
$_['help_default_weight'] = 'Used when the products of an order have no weight. At least 0.5.';
$_['help_cod_payments']   = 'Orders paid with these methods get cash on delivery filled in. Cash On Delivery is selected by default, so ELTA vouchers follow that payment method.';
$_['help_order_status']   = 'Filled in on the order page for after a voucher is created.';
$_['help_address']        = 'The street with its number.';
$_['help_apost_sub_code'] = 'Only when ELTA gave you one, for example for a second warehouse.';

// Button
$_['button_create']      = 'Create voucher';
$_['button_print_label'] = 'Print the label';
$_['button_remove']      = 'Take off the list';

// Error
$_['error_permission']  = 'Warning: You do not have permission to modify ELTA Courier!';
$_['error_warning']     = 'Warning: Please check the form carefully for errors!';
$_['error_required']    = 'This field is required!';
$_['error_weight']      = 'Enter a weight of at least 0.5 kg!';
$_['error_quantity']    = 'Enter a number from 1 to 35!';
$_['error_number']      = 'Enter a number!';
$_['error_cod']         = 'Enter the amount to collect!';
$_['error_order']       = 'Warning: The order was not found!';
$_['error_reload']      = 'Warning: Reload the page and try again!';
$_['error_busy']        = 'Warning: Another voucher is being created. Try again in a moment.';
$_['error_repeat']      = 'Warning: This voucher was already requested. Check the list below.';
$_['error_credentials'] = 'Warning: The ELTA credentials are not complete. Fill them in at Extensions > Manage extensions > Other > ELTA Courier.';
$_['error_voucher']     = 'The voucher was not found.';
$_['error_elta']        = 'ELTA: %s';
$_['error_uncertain']   = 'ELTA gave no clear answer (%s). The voucher may exist: check at ELTA before you create another one.';
$_['error_zipcode']     = 'Enter a Greek postcode, 5 digits!';
