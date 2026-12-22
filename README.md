# digitalizeMe website

One-page site for digitalizeMe. Plain HTML, CSS and JavaScript in `index.html`, with no build step.

## Run it

Open `index.html` in a browser.

## Put it live

Upload `index.html` to any static host, or to the web root of the domain. The only outside request is to Google Fonts.

## Colours

The whole site takes its colours from `--dark`, `--accent`, `--strong` and `--pale` in the `:root` line at the top of `index.html`.

## Common changes

| Change | Where |
|---|---|
| Starting price | Search `index.html` for `R5000`, and change `PRICES.base` |
| Extra pages, extras and their prices | `PRICES`, `PAGES` and `EXTRAS` in the script, under "Build yours" |
| Phone number | Search for `073 038 7838` and `+27730387838` |
| Email address | Search for `jonboyle1982@gmail.com` |
| Sample trades in the preview | The `trades` list in the script at the bottom |

The "Email this to Jon" button opens the visitor's own email app. Email links can't carry attachments, so visitors attach their logo and photos themselves. Words and choices are remembered in the visitor's own browser; pictures are not kept, and nothing is sent to a server.

Logo files are in `logo/`.
