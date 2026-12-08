# Square accounts: setting up a business, testing on staging, going live

Each Square business (a Square account with its own Dashboard and locations) has its own application and credentials. The plugin keeps one **Square account** record per business; a store is linked to one of them. Every account is entered in one place, the **Square Accounts** tab: there is no site-wide application and no default account, and General Settings holds only the Sandbox/Production mode.

**On the first request after an update from an older version**, the application that was entered under General Settings is turned into an ordinary account (called "Demo developer account" unless you had named the old built-in one), and every store that had no account is given it. Their connections, tokens and orders are untouched, and the old settings are left in the database as a backup. Rename or edit the account like any other.

Allow about 15 minutes per business.

## 1. In Square, once per business

Do this signed in to that business's Square account (the screenshots you have show the picker: "Manoush & Co", "Manoush&Co Bankstown", and so on).

1. Open the **Developer Console** for that business, then **Applications**. Create an application if the business has none (Manoush & Co already has one).
2. Open the application. Under **Credentials**, note the **Application ID** and **Application secret** for the mode you are setting up (Sandbox or Production, they are separate).
3. Under **OAuth**, set the **Redirect URL** to the one shown in the plugin (Square Accounts, open the account's editor, step 1). It must match exactly, including `https` on a live site.
4. Under **Webhooks**, **Subscriptions**, add a subscription for the same mode.
   - **Notification URL**: the one shown in the plugin (step 2). It is the same for every business.
   - **Events**: tick every event listed in the plugin (step 3).
   - Copy the subscription's **Signature key**.

## 2. In the plugin

1. **WooCommerce, Settings, Payments, Square Multi-Store, Square Accounts, Add Square account.** The name is typed by you: keys cannot tell the plugin which business they belong to. After a store connects, the card may offer Square's name for the business as a one-click rename.
2. Enter a name (for you only), then for the mode you are setting up the Application ID, Application secret and Webhook signature key. Use the **Sandbox** and **Production** buttons to switch which set you are filling in. **Save account.**
3. If the Application ID does not look like it belongs to the mode, the screen says so. Check you copied it from the right tab of the Developer Console.
4. On the **Pickup Stores** tab, open the store, and in its **Square** section choose the account in **Square account** (a new store is given the account automatically when there is only one). It is locked while the store is connected: disconnect first to move it.
5. Press **Connect to Square** and approve in Square, signed in as that business. Choose the location if Square offers more than one.
6. Press **Check connection** in the store's **Connection health** panel.

Nothing is sent to Square when a page loads. **Check connection** and **Check setup** are the only buttons that ask Square.

## 3. Staging checklist

Do these with the real businesses, in Sandbox first if you have test accounts, then in Production.

| # | Check | Expected |
|---|---|---|
| 1 | Square Accounts tab | The converted account (with all the existing stores) plus one card per business you add; the active mode shown. |
| 2 | Add Manoush & Co with its credentials | Card says **Ready** (credentials and a webhook key saved). |
| 3 | Choose it on a store, Connect, approve | Store shows Connected; health panel **Square application**, **Connection**, **Token** are green. |
| 4 | **Check connection** | **Permissions** green (all 7 granted) and **Square location** green with the location's name. |
| 5 | Place a test order at that store | It is paid, appears in Square, and the order shows that store's Square details. |
| 6 | Change a status or the hours in Square | Webhook arrives: the account card shows **Last webhook received** a few seconds ago; the hours panel shows "Copied from Square". |
| 7 | Repeat 2 to 6 for the second business (Bankstown) | Each store goes to its own Square business; payments do not cross. |
| 8 | Disconnect a store and move it to another account | Allowed only after disconnecting; the other account's stores are untouched. |
| 9 | A store on the converted account | Still connects, pays and syncs as before; nothing needed reconnecting after the update. |
| 10 | Revoke access in Square for one business | That store's panel turns red with "Connection" and "Permissions" explained; other stores stay green. |

## 4. What each message means

| What you see | What it means | What to do |
|---|---|---|
| The Square account "X" has no Sandbox/Production application ID and secret | The account has no credentials for the active mode. | Add them under Square Accounts. |
| Square answered HTTP 401 (… UNAUTHORIZED …) | Square no longer accepts the store's token (expired or revoked). | **Reconnect** the store. |
| Square answered HTTP 403 (… INSUFFICIENT_SCOPES …), or "These permissions were not granted" | The seller did not approve every permission, or an old connection pre-dates a newer feature. | **Reconnect** and approve all permissions. |
| Square answered HTTP 404 … no location with ID … | The location chosen no longer exists for that seller, or belongs to another business. | Choose the location again; if it is missing, check you connected as the right business. |
| The connection was made with a different Square application than this account uses now | The account's Application ID was changed after the store connected. | **Reconnect** the store (this is why a store cannot be moved while connected). |
| Application ID does not look like a Sandbox/Production one | Sandbox IDs begin `sandbox-`; production IDs do not. | Copy the ID again from the matching tab. |
| No notification from X has arrived yet | The Square application is not subscribed, or the signature key differs. | Subscribe it to the notification URL and events shown on the account's editor; re-copy the signature key. |
| Also used by Store Y (same Square location) | Two stores point at one location, usually a browser still signed in as the previous seller. | Disconnect one, then connect it in a separate browser profile signed in as the right business. |

## 5. Going live

1. Back up the database and the plugin folder.
2. Deploy the plugin files, then clear caches.
3. Open Square Accounts: the converted account holds your existing stores, and nothing should need reconnecting. General Settings no longer shows any credentials.
4. Add each business and connect its stores as in section 2, in **Production** mode.
5. Switch the site to Production only when every store's health panel is green in Production.

## 6. Rolling back

The conversion never rewrites a store's connection, and it leaves the old General Settings values in the database, so restoring the previous plugin files works: the older version finds its credentials where it left them, and ignores the extra data (`wqms_accounts`, the account on each store, the application recorded on each connection). An account that stores use cannot be deleted.
