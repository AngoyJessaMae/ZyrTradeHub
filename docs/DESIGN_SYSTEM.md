# ZyrTradeHub Design System

## Foundation

ZyrTradeHub uses Bootstrap 5 with a small application-specific layer in static/css/app.css. Headings use Plus Jakarta Sans and body copy uses Inter, with system fallbacks for offline development.

| Token | Value |
| --- | --- |
| Teal | #0F766E |
| Deep teal | #115E59 |
| Navy | #0F172A |
| Success | #10B981 |
| Mint | #CCFBF1 |
| Canvas | #F8FAFC |
| Slate | #334155 |
| Muted | #64748B |
| Border | #E2E8F0 |

## Layouts and components

- templates/layouts/marketplace.blade.php: public marketplace navigation and footer.
- templates/layouts/app.blade.php: authentication and account pages.
- templates/layouts/dashboard.blade.php: responsive role workspace with collapsible sidebar, profile menu, and notification foundation.
- templates/components/: reusable buttons, fields, selects, validation, statuses, metrics, product cards, tables, pagination, confirmations, modals, skeletons, empty states, and error states.

## Accessibility and responsive behavior

Navigation uses semantic landmarks, visible focusable controls, labels, ARIA attributes, and keyboard-friendly Bootstrap components. The public navigation collapses below 992px; the workspace sidebar becomes a mobile offcanvas-style panel below 992px. The Phase 4 smoke check covers 375px, 768px, 1200px, and 1440px viewport widths.

## Imagery and licensing

Phase 4 uses no third-party raster imagery. The brand mark is an original inline SVG created for ZyrTradeHub, and product imagery is represented by original CSS and Lucide icon compositions. Lucide is used under its ISC license through the installed package; Bootstrap is used under its MIT license. Font files are loaded from the Google Fonts CSS endpoint for local development with system fallbacks.
