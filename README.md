<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="logo/digitalizeme-logo-on-dark.png">
    <img src="logo/digitalizeme-logo.png" alt="digitalizeMe" width="420">
  </picture>
</p>

# digitalizeMe website

The website for digitalizeMe, which builds websites for small to medium businesses in South Africa from R5000 for up to 5 pages.

It's plain HTML, CSS and JavaScript, with no build step and nothing to install. The main site is one page, `index.html`.

## What's on the page

- **Real sites, photo and short form:** two live sites Jon built, his photo, and a "Just ask Jon" form that asks for a name, number and business.
- **Live sample:** visitors type a business name, pick a trade and watch a sample site build itself in 3D.
- **Sample site:** a link to a finished five-page site for a made-up plumber.
- **Build yours, see the price:** visitors choose pages and extras, add their logo, photos, text and colour, and see a preview and running estimate. They can also add custom requests, which are quoted individually.
- **Social posts:** sample posts and the monthly plans.
- **How it works:** a scroll-driven story from sketch to live site.
- **Questions and contact details.**

Visitors can pause the motion, and it stays off for anyone whose device is set to reduce motion.

## View it

Download the repository and open `index.html` in a browser.

## Put it live on cPanel hosting

1. In cPanel, open **Git Version Control**, click **Create** and clone `https://github.com/JonBoyle-Dev/DigitalizeMe.git` into `repositories/DigitalizeMe`.
2. Click **Manage**, then **Pull or Deploy**, then **Deploy HEAD Commit**. This copies the site files into `public_html`, as set in `.cpanel.yml`. If you add a new file, add it there too.
3. After later changes, click **Update from Remote**, then **Deploy HEAD Commit**.

## Put it live with GitHub Pages

1. Go to **Settings > Pages**.
2. Under **Branch**, choose `main` and `/ (root)`, then click **Save**.
3. To use your own domain, add it under **Custom domain** on the same page and follow GitHub's DNS steps.

Any other static host works too. Upload `index.html`, `404.html`, `send.php`, `count.php`, `stats.php`, `count.js`, `privacy.html`, `trades.css`, `robots.txt`, `sitemap.xml`, `images`, `samples`, `plumbers`, `salons`, `guesthouses` and `startups` to the web root.

## Change things

The main page is all in `index.html`. The other files are:

| File | What it is |
|---|---|
| `samples/plumber/index.html` | The Otter & Elbow sample site. Google is asked not to list it |
| `images/share.jpg` | The picture shown when the link is shared on WhatsApp or Facebook |
| `images/sample-plumber.jpg` | Picture of the sample site |
| `images/jon.jpg` | Jon's photo, square. Replace it with a file of the same name to change it |
| `images/work-*.jpg` | Pictures of the two real sites |
| `images/post-*.jpg` | Sample social posts |
| `plumbers`, `salons`, `guesthouses` | A page for each trade, styled by `trades.css`. If you edit that file, raise the number in `trades.css?v=2` on each page so browsers fetch the new one. They show prices too, so check them when a price changes |
| `startups` | Chrome extensions and first versions (MVPs) for start-ups. Also styled by `trades.css` |
| `privacy.html` | Privacy note |
| `send.php` | Emails enquiries from both forms to hello@digitalizeme.co.za. It needs PHP hosting, so it works on cPanel but not on GitHub Pages, where visitors are offered email or WhatsApp instead |
| `404.html` | Shown when a link is wrong. The last line of `.cpanel.yml` adds one line to `.htaccess` so the server uses it, and leaves the rest of that file alone |
| `count.js`, `count.php` | The visitor counter. If you edit `count.js`, raise the number in `count.js?v=1` on every page. A new page needs the same script line, and its address added to `PAGES` in `count.php` and `stats.php` |
| `stats.php` | Private page with the visitor numbers |
| `robots.txt`, `sitemap.xml` | Help Google find the site |

In `index.html`:

| To change | Look for |
|---|---|
| Starting price, pages included, price per extra page | `PRICES` in the script, then search for `R5000` to update the wording |
| Monthly hosting price | `PRICES.hosting` in the script, then search for `R249` in the questions section |
| Extras and their prices | `EXTRAS` in the script. A price of 0 shows as "Included" |
| Social media plans and their monthly prices | `SOCIAL` in the script, then search for `R950` in the questions section |
| Pages visitors can choose | `PAGES` in the script. A new page also needs an entry in `VIEWS` |
| Maximum number of custom requests | `MAXASK` in the script |
| Sample businesses | `trades` in the script |
| Site colours | `--dark`, `--accent`, `--strong` and `--pale` in the `:root` line |
| WhatsApp number | `WHATSAPP` in the script, and `wa.me/27730387838` in the links |
| Phone number shown on the site | `073 038 7838` and `tel:+27730387838`, also in the trade pages |
| Email address | `hello@digitalizeme.co.za` |

## How enquiries arrive

- **Send to Jon** emails hello@digitalizeme.co.za with the visitor's name, contact details and choices. Their logo and photos are attached, up to 8 pictures. `send.php` does this, and Reply goes to the visitor if they gave an email address.
- **Just ask Jon** uses the same `send.php`, with only a name, number and business.
- **WhatsApp it instead** opens a chat with the choices filled in. The visitor adds their pictures and presses send.
- If sending fails, visitors are offered email or WhatsApp.

`send.php` blocks simple spam robots and allows 5 enquiries an hour from one connection. It keeps a small count file in `digitalizeme-data`, outside the public folder. It doesn't keep a copy of the enquiry.

Text and choices are remembered in the visitor's own browser. Pictures and contact details are not kept.

The price shown is an estimate. Hosting and social media posts are optional and shown as a separate monthly amount. The domain's yearly fee and custom requests are quoted separately.

The only outside request the page makes is to Google Fonts.

## Visitor numbers

Open https://digitalizeme.co.za/stats.php and press **Email Jon the link**. The link in that email signs in the phone or computer you open it on for a year, and stops visits from it being counted.

- To see which advert or post works, end its link with a tag, such as `https://digitalizeme.co.za/?from=facebook-post`.
- The counter uses no cookies and keeps only daily totals, in `digitalizeme-data/visits.json`, outside the public folder. Totals older than 400 days are deleted. `privacy.html` says this too, so keep the two in step.
- If someone else gets the sign-in link, delete `digitalizeme-data/stats-key` in cPanel's File Manager and ask for a new link. The old one stops working.

## Logo files

| File in `logo/` | Use it for |
|---|---|
| `digitalizeme-logo` (SVG, PNG) | White or light backgrounds |
| `digitalizeme-logo-on-dark` (SVG, PNG) | Dark backgrounds |
| `digitalizeme-logo-black`, `digitalizeme-logo-white` (SVG) | One-colour printing |
| `digitalizeme-icon` (SVG, PNG) | Profile pictures and app icons |

Use the SVG for print and the PNG for social media.

## Contact

Jon: hello@digitalizeme.co.za
