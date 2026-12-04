# Cart module

Pages and JS only: the `checkout` and order pages, the cart drawer script and the checkout script.
The browser keeps the cart (localStorage, `js/campus-cart.js`); signed in, it is saved by core's `account/cart`.
Signed out, or on a core without that route, the cart stays in the browser.
Prices, tax, delivery and discounts come from `GET cart/quote`, never from the page.

Ported from the Aisle theme at commit 60a04b3 (theme-aisle). A fix to the cart in one theme must be copied to the other.
