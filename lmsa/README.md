# LMSA theme

The flalmsa.org theme: navy and signal orange, a full-width race photo at the top of the home page with the next event right underneath. It works on its own; install it together with the **LMSA Notices** and **LMSA Events** plugins. See the repository README for installing and updating all three from GitHub.

## Editing content

**Appearance › Customize › LMSA Site Content** holds everything the theme adds:

- **Home page: top banner**: heading, intro, two buttons, the main photo, and a second photo for the About section (the main photo is used if it is empty).
- **Club details**: about text, fleets, sponsors and social links.

**Settings › LMSA Events** is the **LMSA Events** plugin's own page: the calendar feed, the event labels and links, and the racing results page. Upcoming events are read automatically from the club's public Google Calendar (iCal feed), refreshed hourly. Add, move or cancel events in Google Calendar; repeating series, skipped dates and moved dates are handled. **Event labels and links** is a list of rules: each looks at the event title (*is exactly*, *contains* some text, or *matches* a regular expression) and can give the event a label, a highlight (the accent style used for regattas) and a link, or **hide** it. Hide rules are for holiday markers typed into the calendar and use *is exactly*, so "Thanksgiving" is hidden but "After Christmas Party" is not; any matching hide rule hides the event. An event gets the label of the first matching rule that has a label, and the link of the first matching rule that has a link; a link in its Google Calendar description always wins. An event with no label from a matching rule gets the **Default label** ("Club event"). Use the arrows to reorder and **Test an event title** to check a title against the rules on the page, saved or not. If Google is briefly unreachable, the last good copy is shown; with no events at all, the home page links to the Calendar page instead.

Everything else comes from existing WordPress content:

- **Notice bar**: managed with the **LMSA Notices** plugin (`wp-content/plugins/lmsa-notices`), so it works with any theme. Add notices under **Notices** in the admin menu, or with the **Post a site notice** box on the Dashboard. Each has a message, a type (Race notice, Cancelled, Weather, Club news; Cancelled and Weather show in red), an optional link and an optional "Hide after" date, after which it disappears by itself. Schedule one for later with the Publish box. Several notices stack. Only Editors and Administrators can add, change or remove notices (they show on every page); Authors and Contributors don't see them. Install and activate the plugin alongside the theme.

- **Widgets** (Appearance › Widgets): the widget areas use the same IDs as Twenty Ten, so widgets stay put when switching themes either way. **Page sidebar** shows beside inner pages. **Lake conditions** (the weather map) shows on the home page and beside inner pages; **Sponsor logos 1–4** (Twenty Ten's footer areas) appear together as logo tiles on every page; add each logo as an Image block. The Customizer's text sponsor list is only used when there are no logos.
- **Main menu**: Appearance › Menus, "Main menu" location. Two levels; submenus become dropdowns.
- **"From the club"**: the home page's own content, edited in the block editor.
- **Latest results**: the newest links on the Racing Results page, read automatically (by the LMSA Events plugin).
- **Saved copies of the home page**: the host's CDN and browsers can keep a page for weeks, so the home page's "Next up" strip, event cards and latest results update themselves. The LMSA Events plugin refreshes `uploads/lmsa/home.json` every hour (and when the calendar settings or a page are saved), and a small script in the home page (`assets/js/live.js`) reads it; past events are hidden even if the file can't be read. See `inc/events.php`.
- **"In this section"**: built from page parents (Page › Attributes › Parent).
- **Footer links**: the main menu's sections, unless a menu is assigned to "Footer menu".
- **Logo**: the club badge comes from the **Site Icon** (Settings › General, or Customize › Site Identity), shown as a circle in the header and footer. Setting a **Logo** in Customize › Site Identity overrides it. With neither set, a flag mark is shown.
- **Street address** (footer): Customize › LMSA Site Content › Club details.

## How the theme is put together

All the styles are in `assets/css/theme.css`; colors, fonts, corner radius and shadows are variables in its `:root` block, so each is set in one place. `style.css` only names the theme for WordPress. The fonts (Archivo and Inter) are served from the theme itself, `assets/fonts/` with `assets/css/fonts.css`, so pages make no requests to Google; both are under the SIL Open Font License (license files alongside). The home page is `front-page.php`: the hero (`template-parts/hero.php`) and then the sections in `template-parts/front/`.
