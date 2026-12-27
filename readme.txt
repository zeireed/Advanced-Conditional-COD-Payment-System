=== Advanced Conditional COD Payment System ===
Contributors: iamnazmussakib, showhan, kausaralm
Tags: woocommerce, payment, conditional, cash-on-delivery, conditional cod
Requires at least: 5.6
Tested up to: 7.2
Stable tag: 1.0.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced Conditional COD Payment System allows you to add a conditional advance payment for Cash on Delivery orders in WooCommerce.

== Description ==

Advanced Conditional COD Payment System plugin lets WooCommerce store owners set up a conditional advance payment requirement for Cash on Delivery (COD) orders. When the order total exceeds a specified amount, customers must pay a percentage of the total order amount in advance using other payment methods. The plugin provides a checkbox during checkout, and when checked, it calculates the advance payment and hides the COD option. Customers will receive an order confirmation with the details of the advance payment and the remaining amount to be paid upon delivery.

= Features =

* Set a minimum order total to trigger advance payment.
* Define the percentage of the order total required as advance payment.
* Display a customizable message to customers about the advance payment.
* Dynamically update the order total during checkout based on the advance payment.
* Show advance payments in order emails and on the order details page.

== Installation ==
1. You must have Woocommerce installed and activeted on your website.
2. Upload the plugin files to the `/wp-content/plugins/advanced-conditional-cod-payment-system` directory, or install the plugin through the WordPress plugins screen directly.
3. Activate the plugin through the 'Plugins' screen in WordPress.
4. Use the WooCommerce->Advance Payment Settings screen to configure the plugin.

== Frequently Asked Questions ==

= How do I configure the advance payment settings? =

Go to WooCommerce->Advance Payment Settings to configure the minimum order total, advance payment percentage, and the description message shown during checkout.

= What payment methods can customers use for the advance payment? =

Customers can use any available payment methods except Cash on Delivery for the advance payment.

= How will customers know the remaining amount to be paid upon delivery? =

Customers will receive an order confirmation email detailing the advance payment and the remaining amount to be paid in cash upon delivery.

== Screenshots ==

1. Plugin View
2. Go To Here To Edit This Plugin
3. Plugin settings page in WooCommerce
4. Frontend View

== Changelog ==

= 1.0.1 =
* Fix: the advance payment is now applied to the order. Before, customers who ticked the advance payment box were charged the full order total by the payment gateway (for example SSLCommerz), although the checkout showed the advance amount.
* Fix: the checkout shows the amount to pay now, the order total and the amount due on delivery, in the store's price format.
* Fix: the advance payment box keeps working after the checkout refreshes.
* New: an order note records the order total, the advance paid and the amount due on delivery.
* Fix: the order total stays at the advance amount when the order is saved or recalculated in the admin. The remaining amount is kept as a "Due on delivery" order line.
* New: the thank you page, My Account, emails and invoices show the order total, the amount paid in advance and the amount due on delivery.
* New: invoice support for PDF Invoices & Packing Slips for WooCommerce, Challan (PDF Invoice & Packing Slip for WooCommerce) and Social Order Manager for WooCommerce, and any invoice plugin that uses WooCommerce's order totals.
* Fix: SSLCommerz Payment Gateway (hosted checkout) no longer shows "405 Method Not Allowed" when the customer is sent to the payment page.
* Fix: the admin order screen shows the advance amounts only on orders with an advance payment.
* Fix: the admin orders script loads from the correct address.
* Tested up to WordPress 7.2 and WooCommerce 11.3.
* Declared compatibility with WooCommerce High-Performance Order Storage (HPOS).
* Added Advance Paid and Remaining Amount columns to the HPOS orders list.
* Added direct file access protection to all PHP files.
* Removed leftover debug output from the checkout payment gateway filter.
* Synced Requires at least / Requires PHP headers with the main plugin file.

= 1.0 =
* Initial release of Advanced Conditional COD Payment System.


Ordered list:

1. Configure settings in WooCommerce.
2. Enable the advance payment checkbox on the checkout page.
3. Process orders with advance payment and COD.

Unordered list:

* Easy to configure.
* Dynamic updates based on user input.
* Clear communication of payment requirements to customers.

== Upgrade Notice ==

= 1.0.1 =
Important fix: customers who chose advance payment were charged the full order total. Update to charge only the advance.
