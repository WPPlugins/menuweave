=== MenuWeave – Nested Menus & Menu Duplicator ===
Contributors: rakib417
Tags: menu, nav menu, navigation, submenu, duplicate menu
Requires at least: 5.4
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 2.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Attach any other WordPress menu as the sub-menu of a menu item, duplicate a whole menu in one click, and copy or delete menu items in bulk.

== Description ==

MenuWeave lets one menu appear as the drop-down of an item in another menu.

Build a "Products" menu once. Attach it under the Products item in your main menu, under the Products item in your footer menu, and under the Products item in your mobile menu. Edit the Products menu once and all three update. No duplicated items, no drag-and-drop of the same twenty links into three different menus, no forgetting one of them when something changes.

Nesting happens inside the normal WordPress menu screen. There is no separate builder to learn, no shortcodes, and no settings to fill in.

= What it does =

* Attaches any menu as the sub-menu of any menu item.
* Keeps the attached menu's own hierarchy, so sub-items of sub-items still work.
* Updates everywhere at once when you edit the attached menu.
* Lets the same menu be attached in more than one place.
* Works with the menu you already have. It changes nothing in the database beyond a single setting per item.
* Duplicates a whole menu, at any size, from Appearance &rarr; Duplicate Menu.
* Copies or deletes a chosen set of menu items in bulk, with a parent's children ticked along with it.

= Duplicating a menu =

Appearance &rarr; Duplicate Menu lists every menu on the site with its item count. Press **Duplicate** next to one, give the copy a name, and the new menu is created straight away and then filled in.

Everything on each item is carried over: its title, URL, description, title attribute, link target, CSS classes, link relationship, its position, and its place in the hierarchy however many levels down it sits. Menus attached with MenuWeave come across too, so a duplicated menu nests exactly as the original did. The menu you copied is not touched.

Menus are copied a little at a time, with a progress bar, so there is no size a menu can reach that runs into your host's request timeout. Each request copies for a share of the time your host allows and then hands back to the browser, so a fast server finishes in one pass and a slow one simply takes a few more, with nothing to configure either way. Leave the tab open until it reports that it has finished.

= Selecting items in bulk =

Appearance &rarr; Duplicate Menu lets you tick individual items. Ticking an item ticks everything nested under it, so you take or leave a branch as a whole; untick a child to leave it behind. The ticked items can then be copied into a new menu of their own, or deleted.

Deleting is permanent, as it is in the menu editor, so it asks first and tells you how many items it is about to remove. If you delete an item but keep one of its children, that child moves up a level rather than disappearing or resurfacing at the top of the menu.

It works on the menu as it was last saved. If you have dragged items about in the editor without saving, save first.

= Typical uses =

* One product or category menu reused in the header, the footer and the mobile menu.
* A copy of a large category menu to trim down into a short one, instead of building it from nothing.
* A shared "Company" or "Support" drop-down that several menus point at.
* Large multi-column menus assembled from smaller menus that different people maintain.
* A staging menu you can swap in by changing one item instead of rebuilding a menu.

= Three ways to attach a menu =

The plugin checks these in order and uses the first one that points at a menu that actually exists.

1. **The dropdown.** Appearance &rarr; Menus, expand a menu item, choose a menu under "Load sub-items from menu". This is the normal way.
2. **A CSS class.** Put `nested-menu-73` or `nested-menu-products` in the item's CSS Classes field. Accepts a menu ID or a menu slug.
3. **The URL field.** Set the item's URL to `#73`, `#menu-73` or `#nested-menu-73`. Only those forms are treated as a nested menu, so an ordinary anchor such as `#contact` is left alone.

Options 2 and 3 exist for a practical reason. Some themes and menu plugins replace the menu editor's walker, and when they do, custom fields added by any plugin silently disappear. CSS Classes and URL are core fields that always render, so there is always a way to configure the plugin no matter what your theme does.

If a value stops working, because the menu was deleted or a slug was mistyped, the plugin moves on to the next option instead of giving up. A stale dropdown value cannot hide a working CSS class.

= Styling the result =

Two classes are added for you, so a nested drop-down can be styled differently from a normal one:

* `nstm-has-nested-menu` on the item that pulls in a menu.
* `nstm-nested-item` on every item that was pulled in.

= Scope and limits =

This plugin works with **classic menus**, meaning anything rendered through `wp_nav_menu()`. That covers classic themes, most page builders, and the great majority of commercial themes.

It does **not** work with the block theme Navigation block. Block themes render navigation through the block editor and the REST API, which do not use the menu system this plugin extends. If your theme has an Appearance &rarr; Menus screen, you are in the right place.

The menu editor and the REST API are deliberately left untouched, so your menus are always saved exactly as you built them. The nesting is applied when the menu is displayed, never when it is stored.

= Loop and depth protection =

A menu cannot embed itself. A chain such as menu A pulling in menu B which pulls in menu A is detected and stopped rather than looping forever. Nesting is capped at five levels deep by default, and developers can change that with a filter.

= Duplicating and the front end =

Duplication reads a menu exactly as it is stored, so a copy contains the items you added yourself and not the items MenuWeave adds when the menu is displayed. Copying a menu whose items pull in other menus gives you a menu that pulls in those same menus, not a flattened snapshot of them.

= Privacy =

The plugin stores nothing about visitors, sets no cookies, sends nothing to any external service, and loads no third-party scripts. The only thing it writes is one setting per menu item, and uninstalling removes it.

== Installation ==

= From your dashboard =

1. Go to Plugins &rarr; Add New.
2. Search for "MenuWeave".
3. Click Install Now, then Activate.

= Uploading the ZIP =

1. Download the plugin ZIP.
2. Go to Plugins &rarr; Add New &rarr; Upload Plugin.
3. Choose the ZIP, click Install Now, then Activate.

= Manually over FTP =

1. Unzip the plugin.
2. Upload the `menuweave` folder to `/wp-content/plugins/`.
3. Activate it from the Plugins screen.

= Setting it up =

There is nothing to configure. Once the plugin is active:

1. Go to Appearance &rarr; Menus.
2. Pick or create the menu you want to use as a drop-down, for example "Products". Add its items and save.
3. Switch to the menu that should show that drop-down, for example your main menu.
4. Click the arrow on the item that should open it, for example the "Products" item.
5. Under **Load sub-items from menu**, choose "Products".
6. Save the menu and view your site. The Products item now opens the Products menu.

To attach the same menu somewhere else, repeat steps 3 to 6 on another menu. To detach it, set the dropdown back to "— None —".

To copy a whole menu rather than attach one, go to Appearance &rarr; Duplicate Menu, press **Duplicate** beside the menu you want, and give the copy a name.

== Frequently Asked Questions ==

= Do I need to change my theme? =

No. The plugin works with whatever your theme already outputs, as long as it uses the classic menu system.

= I see "Load sub-items from menu" twice =

You are running MenuWeave alongside an older copy of it, which may still be called Nested Menus. MenuWeave hides the older copy's dropdown, so you should see only one; a notice at the top of Appearance &rarr; Menus names the plugin to deactivate.

If both are still showing, add `add_filter( 'nstm_hide_duplicate_field', '__return_false' );` somewhere and you have chosen to keep them both, in which case use the one labelled **(MenuWeave)** — that is the one that is saved.

= I do not see the "Load sub-items from menu" dropdown =

Your theme or another menu plugin has replaced the menu editor, which removes custom fields from every plugin, not just this one. Use one of the two fallbacks instead.

Put `nested-menu-73` in the item's **CSS Classes** field, replacing 73 with the ID of the menu you want, or `nested-menu-products` using the menu's slug. If the CSS Classes field is not visible, open **Screen Options** at the top of the Menus screen and tick "CSS Classes".

If neither field is available, set the item's **URL** to `#73`.

= Where do I find a menu's ID or slug? =

Turn on the debug panel described below. It lists every menu with its ID and slug. You can also see the ID in the address bar when you open a menu in Appearance &rarr; Menus, in the `menu=` part of the URL.

= Nothing shows up on the front end =

Work through this in order.

1. Confirm the attached menu actually has items in it. An empty menu produces nothing.
2. Confirm your theme renders the menu with `wp_nav_menu()` and not the Navigation block. If your theme has no Appearance &rarr; Menus screen, this plugin cannot help.
3. Confirm your theme's menu is not limited in depth. Some themes pass a `depth` argument to `wp_nav_menu()` that stops sub-items from being displayed at all.
4. Clear any page cache or CDN cache. Menus are part of the page HTML and will be cached with it.
5. Turn on the debug panel and check what the plugin sees.

= How do I use the debug panel? =

Add this line to `wp-config.php`:

`define( 'NSTM_DEBUG', true );`

Then load any page on the front of your site while logged in as an administrator, with `?nstm_debug=1` added to the address. A panel appears at the bottom listing every menu with its ID, slug and item count, and every item the plugin resolves a nested menu for.

Remove the line from `wp-config.php` when you are done. The panel does nothing at all while the constant is absent, so it costs nothing on a live site.

= Can the same menu be attached to more than one item? =

Yes, and that is the main reason to use the plugin. Attach it in as many menus as you like, or more than once within the same menu, and edit it in one place.

= Can a nested menu contain another nested menu? =

Yes, up to five levels by default. Loops such as A inside B inside A are detected and stopped.

= Does it work with mega menu themes and page builders? =

If they render menus with `wp_nav_menu()`, yes. Most do. Because the items are injected before your theme's walker runs, the theme styles them as ordinary sub-items.

= Will it slow my site down? =

It reads each attached menu when a menu is displayed, so a page showing one menu with one menu attached to it reads two menus instead of one. `wp_get_nav_menu_items()` runs a query per menu, so if you attach a great many menus on a busy site, run it behind a page cache as you would any other menu-heavy theme.

= Does it change my menus in the database? =

No. Nesting is applied when a menu is displayed. What you see in Appearance &rarr; Menus is always exactly what is stored, so saving a menu can never write injected items into it.

= What happens if I delete a menu that is attached somewhere? =

The item simply stops showing a drop-down. Nothing breaks, and nothing is left in a broken state.

= Does uninstalling clean up after itself? =

Yes. Deleting the plugin removes its setting from every menu item, on every site of a multisite network.

= Is it translation ready? =

Yes. All text is translatable under the `menuweave` text domain. Translations are supplied by translate.wordpress.org and WordPress loads them automatically, so no language files are bundled.

== Screenshots ==

1. The "Load sub-items from menu" setting on a menu item in Appearance &rarr; Menus.
2. The result on the front end: the Products menu appears as the drop-down of the Products item.
3. Appearance &rarr; Duplicate Menu: copy a whole menu, or choose items to copy or delete.
4. Before anything is deleted, MenuWeave lists exactly what will be removed.

== Developers ==

Five filters are available.

**Turn expansion off for a particular menu**

`add_filter( 'nstm_enabled', function ( $enabled, $menu ) {
	return 'footer-menu' === $menu->slug ? false : $enabled;
}, 10, 2 );`

**Change how deep nesting may go**

`add_filter( 'nstm_max_depth', function ( $depth ) {
	return 2;
} );`

**Change each injected item before it is added**

`add_filter( 'nstm_nested_item', function ( $child, $host, $nested_menu_id ) {
	$child->classes[] = 'from-menu-' . $nested_menu_id;
	return $child;
}, 10, 3 );`

Every injected item also carries an `nstm_host` property holding the ID of the menu item it was attached to.

**Leave a superseded copy of this plugin working**

`add_filter( 'nstm_hide_duplicate_field', '__return_false' );`

**Change how long one request spends copying**

`add_filter( 'nstm_duplicate_time_budget', function ( $seconds, $limit ) {
	return $limit * 0.75;
}, 10, 2 );`

Duplication copies for half of whatever execution limit your host reports, up to fifteen seconds, then hands back to the browser to continue. The cap is there because PHP's limit is not the only one a request has to survive: a web server or load balancer in front of it usually cuts requests off sooner, and a request cut off mid-copy loses the record of what it had done. Raise it with this filter on a host that allows long requests, or lower it if requests are still being cut off. Nothing is counted in items, so the pace follows the server rather than a number set in advance.

== Changelog ==

= 2.3.1 =
* Fixed messages on the Duplicate Menu screen that showed a literal "%s" instead of a number or name: the selected count, the delete confirmation, and the finished notices.
* Tested up to WordPress 7.2.

= 2.3.0 =
* Bulk selection has been taken off Appearance &rarr; Menus. The menu editor is left exactly as WordPress draws it, and items are removed there one at a time as before. Choosing items in bulk, to copy or to delete, is on Appearance &rarr; Duplicate Menu, which is where it works without touching a screen that other plugins also build on.
* The nesting setting is now submitted under a name of this plugin's own, and written after everything else has had its turn. An older copy of this plugin, from before the rename, submits its dropdown under the name this one used to use. Two fields sharing one name is why the setting could not be saved while both were installed: a browser sends only the last field of a given name, so whatever you chose in the other dropdown was discarded before the request left your computer. Both now arrive, and the one marked MenuWeave is the one that takes effect.
* A superseded copy of this plugin, from before it was renamed, no longer does the same work twice. It put a second "Load sub-items from menu" dropdown on every menu item, which is why the setting would not save, and it inserted every nested menu a second time, which is why items appeared twice on the front end. Both are now taken off the hooks. The editor explains what happened and which plugin to deactivate. This is deliberately the narrowest case there is: what is removed is a copy of this same plugin, identified by it carrying this plugin's own private storage key, which nothing else has reason to hold. Only the two hooks this plugin also uses are touched, the older copy is not deactivated, nothing is written to its data, and `nstm_hide_duplicate_field` turns the whole thing off. Which plugins are copies is worked out once and kept until the active plugins change, so a page a visitor asks for pays nothing for it.
* Nested items are no longer inserted twice on the front end when an older copy of this plugin has already inserted them. A menu item belongs to exactly one menu, so an item of the nested menu sitting directly after the host means somebody has already put it there, and it is not put there again. Two copies of that field are submitted under one name, so the browser sends only the last of them and whichever you filled in is discarded before it reaches the site. Nothing can be recovered from inside the plugin at that point, but the cause no longer has to be hunted for. A plugin that adds a menu item field of its own is not a conflict and is not named.
* A second copy of the plugin now stands down instead of adding its menu item field alongside the first. Two copies each add a field under the same name, so whichever draws last decides what is saved and the one you filled in is discarded. The copy that loads second now says so in a notice rather than quietly breaking the setting.
* The menu editor no longer carries a copy of the site's menu list inside every menu item. On a menu of seven hundred items with ten menus on the site that was over eight thousand dropdown entries and roughly three megabytes of markup, on the heaviest screen WordPress has; browsers were running out of memory and dropping the tab. Each dropdown now arrives holding only what that item is set to, and the rest of the list is put in the moment the dropdown is used. Same screen, same behaviour, about an eighth of the elements.
* The menu editor form now carries one nonce rather than one per menu item, which halves the number of form fields this plugin adds. PHP discards everything past `max_input_vars`, a thousand by default, and the menu editor already approaches that on a large menu without help.
* The menu editor no longer asks the database for the list of menus once per menu item. Drawing the nesting dropdown on a menu of seven hundred items ran seven hundred identical term queries; it now runs one. This was the single largest cost the plugin added to the slowest screen in the admin.
* Menu reads are remembered for the length of a request, so a menu attached to several items is read once rather than once per item, and the bulk screens read a menu once rather than three times. What was remembered is dropped the moment WordPress reports a menu or a menu item changing, so no answer can outlive a write. Front end reads are deliberately left out of this, because the same menu legitimately gives different answers at different depths of nesting.
* Copying and deleting now read menu items a hundred at a time instead of one at a time. A seven hundred item copy went from roughly fifteen hundred queries to about thirty.
* The menu editor, the duplicate screen and the endpoints behind them are no longer loaded on front end requests. A page a visitor asks for now opens sixteen of the plugin's files instead of thirty-six.
* Ticking a box in a large selection no longer walks the whole list to find the box that was ticked, or rebuilds the list on every tick.
* Fixed an integer being passed where `esc_attr()` expects a string.

= 2.2.1 =
* Fixed the browser keeping an old copy of the plugin's scripts after an update, which left new PHP answering an old script. On the Duplicate Menu screen that showed up as a confirmation box reading "undefined", followed by "The deletion was not confirmed, so nothing was deleted." Nothing was ever at risk, and nothing was deleted, but the screen could not be used until the browser was forced to refetch.
* Scripts and styles are now addressed by the modification time of the file itself rather than by the plugin version, so the address changes whenever the file does and a stale copy cannot be served.

= 2.2.0 =
* Added bulk selection. Tick menu items and either copy the selection into a new menu or delete it, from Appearance &rarr; Duplicate Menu or from Appearance &rarr; Menus itself.
* Ticking an item ticks everything nested under it, so a branch is taken or left as a whole. Untick individual children to leave them out.
* Deleting an item while keeping one of its children moves that child up a level, which is what the menu editor does. Without it WordPress would show the child at the top level instead, because a menu item whose parent is missing is rendered there rather than dropped.
* Ticking an item that did not get a checkbox of its own no longer lets the item above it take a neighbouring branch along with it.
* Deleting happens in two steps. The first works out what your selection actually comes to, reading the menu as it is stored, and lists those items by name without touching any of them. Nothing is deleted, and nothing is moved, until you confirm that list. A selection that picked up more than you meant is something you can see in a list; it is not something you can see in a number.
* Every request that deletes carries the confirmation, not just the first, so no part of a deletion can run on a job nobody agreed to.
* In the menu editor, the list to confirm comes from what is stored rather than from what is on screen, which is what you want if you have dragged items about without saving.
* Selections are sent as one field rather than one per item, so PHP's `max_input_vars` cannot silently drop part of a large selection.
* A selection is checked against the menu it claims to be from, so an item ID belonging to another menu is ignored.
* Both operations run across several requests with a progress bar, the same way whole-menu duplication already did, so the size of a selection does not matter.

= 2.1.1 =
* Fixed a duplicated menu finishing with no items in it and still reporting success. Every reason an item could not be copied was discarded, and the progress bar was filled from the number of items the copy set out to make rather than the number it made, so a copy that created nothing looked exactly like one that created everything. The screen now reports how many items were left out and why.
* Fixed a copy stopping partway on hosts whose real timeout is shorter than the execution limit PHP reports. A request now spends at most fifteen seconds copying, whatever limit the host reports, so it always returns in time to record its progress. `nstm_duplicate_time_budget` still overrides this.
* Fixed a duplicated menu reporting that it holds no items when it holds many. Item counting is deferred while copying for speed, and a request that was cut off never wrote the count back. The count is now recalculated when the copy finishes.
* Fixed an item pointing at a post, term or post type archive that has since been deleted ending the request and stopping the whole copy. Such an item is now left out and named on screen, and the rest of the menu copies.
* Fixed a backslash in an item's title or description being lost in the copy, and the same in the name given to the new menu.
* An item injected by another plugin without the properties core sets no longer raises a notice when its `nstm_host` is read.

= 2.1.0 =
* Renamed the plugin to MenuWeave. The slug and text domain are now `menuweave` and the main file is `menuweave.php`. The `nstm_` filters, the `nstm-has-nested-menu` and `nstm-nested-item` CSS classes, and the setting stored on each menu item are unchanged, so existing menus keep working.
* Added Appearance &rarr; Duplicate Menu: copy any menu, with every item and every level of nesting, into a new menu you name. The original is left untouched.
* Menus are duplicated a little at a time with a progress bar, so a menu of any size copies without hitting the request timeout. Each request copies for a share of the execution time the host reports rather than a set number of items, so the pace suits the server it runs on with nothing to configure.
* A duplicated item keeps its title, URL, description, title attribute, link target, CSS classes, link relationship, position and parent, along with the nested menu the plugin had attached to it and any meta added by other plugins.
* Duplication reads menus as they are stored, so the items the plugin injects for display are never written into the copy.
* A menu with a damaged parent reference still copies in full. An item whose parent is missing is placed at the top level rather than being dropped.

= 2.0.1 =
* Fixed the same menu attached to two items in one menu losing its sub-items. Injected items now get a database ID that is used only once per menu, so every copy keeps its own hierarchy.
* The URL field no longer treats every anchor as a nested menu. `#73`, `#menu-73` and `#nested-menu-73` still work, while an ordinary anchor such as `#contact` is ignored.
* Menu editor AJAX requests are now matched against the four actions WordPress actually uses, instead of any action containing the word "menu". Front end AJAX menu loaders are no longer affected by their action name.
* Menu items supplied by other plugins without the properties core sets no longer raise a notice.
* A callback on `nstm_nested_item` that returns something other than an object now removes the item instead of causing an error.
* Corrected the performance note in the FAQ.
* Removed the manual translation loading. WordPress has loaded translations for directory-hosted plugins automatically since 4.6.
* Tested up to WordPress 7.1.

= 2.0.0 =
* Rewrote the plugin as a set of single-purpose classes, wired together in one place. Nesting behaves exactly as before.
* The main file is now `nested-menus.php`, matching the plugin slug.
* Each way of configuring a nested menu is now a separate class, so the lookup order lives in one place.
* A value that no longer resolves now falls through to the next option instead of ending the lookup. Previously only the CSS class did this.
* Added a WordPress Coding Standards config and a build ignore file.
* Expanded the documentation.

= 1.2.0 =
* An unresolvable `nested-menu-*` CSS class now falls through to the URL field instead of stopping the lookup.
* Menu editor AJAX requests are no longer expanded, while other AJAX requests still are, so front-end AJAX menu loaders keep working.
* Added the `nstm_max_depth` filter.
* The recursion guard is now released even if a third-party callback throws.
* The debug panel is off unless `NSTM_DEBUG` is defined, so it costs nothing on a live site.
* Added translation loading and an uninstall routine that removes the plugin's data, including on multisite.

= 1.1.0 =
* Added the CSS class and URL field as alternatives to the dropdown.
* Injected items are renumbered so `wp_nav_menu()` cannot drop them.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 2.3.1 =
Fixes "%s" showing in place of numbers and names on the Duplicate Menu screen, including the delete confirmation.

= 2.3.0 =
Removes bulk selection from the menu editor; it remains on the Duplicate Menu screen. Also a performance release. Large menus are much faster to edit, copy and delete, and the plugin no longer loads its admin code on front end requests. No behaviour changes.

= 2.2.1 =
Fixes browsers holding on to an old copy of the plugin's scripts after an update, which broke the Delete selected button. Recommended for anyone who installed 2.2.0.

= 2.2.0 =
Adds bulk selection of menu items, with copy and delete, on both the Duplicate Menu screen and the menu editor. Ticking a parent ticks its children, and deleting lists exactly what it is about to remove before it removes any of it.

= 2.1.1 =
Fixes menu duplication finishing with an empty menu, or an empty item count, while reporting success. Recommended for anyone duplicating large menus.

= 2.1.0 =
Renames the plugin to MenuWeave and adds Appearance > Duplicate Menu for copying a whole menu, at any size, into a new one. Nesting and your existing settings are unchanged.

= 2.0.1 =
Fixes a menu attached to more than one item in the same menu losing its sub-items, and stops ordinary anchor links such as #contact being treated as nested menus. Filter names and CSS classes are unchanged.

= 2.0.0 =
Internal restructure only. Nesting behaves as before and your existing settings are kept.
