This is the **Product Bible** for **PaidFor.net**.

This document transforms the abstract ideas into a concrete build plan. It defines exactly what you are building, how it looks, and why it matters.

---

### 1. The Brand Identity

* **Name:** `PaidFor.net`
* **The Tagline:** *"The Internet's Ledger of Purchased Opinions."*
* **The Vibe:** **Forensic, Immutable, Cold.**
* It is not a "community" or a "social network."
* It is a **Utility.** It feels like a government database or a financial terminal.
* It does not "judge"; it just "shows the receipt."



### 2. The Visual Language (The "Receipt" Aesthetic)

The design must reinforce the idea that *everything* is a transaction.

* **Color Palette:** **Stark Monochrome.**
* **Ink Black (`#000000`):** For text, borders, and graphs.
* **Receipt White (`#F4F4F4`):** A slightly textured, off-white background (like thermal paper).
* **Alert Red (`#FF3B30`):** Used *only* for the "Paid For" stamp or high-risk warnings.
* **No gradients, no drop shadows, no rounded corners.** Sharp edges only.


* **Typography:** **Monospace Only.**
* *Headers:* `Space Mono` or `Courier Prime` (Bold).
* *Body:* `JetBrains Mono` or `Roboto Mono`.
* *Why?* Monospace fonts imply raw data, code, and financial ledgers.


* **UI Elements:**
* **Borders:** All divs have a `1px solid black` border.
* **The Ticker:** A scrolling marquee at the top showing live data.
* **The Stamp:** Instead of a checkmark, use a rubber-stamp aesthetic for ratings (e.g., **[SCRIPTED]**, **[AUTHENTIC]**).



---

### 3. Core Features & Architecture

#### A. The "Live Ledger" (Homepage)

Instead of a generic landing page, show the firehose of data immediately.

* **The Component:** An infinite scroll list of the latest sponsorships detected by your Vultr scraper.
* **The Format:**
> `[2026-01-19 09:42]` **LinusTechTips** accepted transaction from **dbrand**.
> *Est. Value: $14,500* | *Script Fidelity: 12% (Authentic)* | *Link: [dbrand.com/ltt*](https://www.google.com/search?q=https://dbrand.com/ltt)



#### B. The "Brand Dossier" (The Venue Page)

* **URL:** `paidfor.net/brand/nordvpn`
* **The Hook:** A forensic audit of the company's marketing spend.
* **Key Metrics (Renamed):**
1. **The Total Bill:** "$4.2M Est. Spend (2025)."
2. **Script Fidelity:** "98% Robotic" (Shows a diff of the script everyone read).
3. **The Payroll:** List of top 10 creators on their payroll.
4. **The Pricing:** "Best detected code: **75% OFF** (Code: PEWDIEPIE)."



#### C. The "Creator Report Card" (The Seller Page)

* **URL:** `paidfor.net/creator/mrbeast`
* **The Hook:** "Is this person a sellout?"
* **Key Metrics:**
1. **Sellout Ratio:** "% of videos with a sponsor."
2. **Risk Score:** "Promoted 3 known scams in 2024."
3. **Top Patrons:** "Funded chiefly by: Honey, SeatGeek."



#### D. The "Conflict Check" (Browser Extension / Search)

* **The Feature:** A search bar where you paste a YouTube URL.
* **The Result:**
> *"WARNING: This video contains a paid segment for **BetterHelp**. The creator has received an estimated **$150,000** from this brand over their career."*



---

### 4. The Selling Points (Marketing)

| Audience | The "Pain" | The "PaidFor" Pitch |
| --- | --- | --- |
| **Skeptics** | "I hate being tricked by ads." | "See exactly who paid for the opinion you're watching." |
| **Marketers** | "I need to know my competitor's strategy." | "Download the full ledger of NordVPN's ad spend and scripts." |
| **Traders** | "Are influencers pumping this coin?" | "Real-time alerts when 5+ creators shill the same token." |
| **Shoppers** | "I want a discount code that works." | "We scraped the newest, deepest discount codes from yesterday's uploads." |

---

### 5. Monetization Strategy (The "Open Core" Model)

* **Tier 1: Public (Free)**
* Search for any Brand or Creator.
* See the "Score" and "Top 5" lists.
* *Goal:* Traffic & Virality (The "Wikipedia" layer).


* **Tier 2: The "Insider" ($9/mo - For Super Users/Traders)**
* **"Early Alerts":** Get notified *instantly* when a specific brand/token is mentioned.
* **"Scam Radar":** Access to the "Hidden Links" and "Redirect" forensics (exposing bit.ly links).


* **Tier 3: The "Enterprise" ($299/mo - For Agencies)**
* **"Full Export":** Download the CSV of *every* ad read for a specific industry (e.g., "Meal Kits").
* **"Script Vault":** Full access to the text-diff database to see competitor copy.



---

### 6. The "MVP" Roadmap (Next 14 Days)

* **Day 1-3:** **The Scraper (Backend)**
* Setup Vultr VPS + IPv6 Rotation.
* Ingest SponsorBlock Dump (The 2016-2025 Backfill).
* Start scraping Metadata + Comments.


* **Day 4-7:** **The Refinery (Logic)**
* Build `IdentifyBrands` job (Regex matching).
* Build `CalculateForensics` job (Spend, Fidelity).


* **Day 8-12:** **The Ledger (Frontend)**
* Build Astro pages for `/brand/[slug]` and `/creator/[id]`.
* Style with the "Receipt" aesthetic (TailwindCSS + Monospace).


* **Day 13-14:** **Launch**
* Deploy to `paidfor.net`.
* Post the "Linus Tech Tips Report Card" to Reddit/Twitter as the viral hook.



### Summary

You are not building a blog. You are building a **Financial Terminal for Influence.**
Every pixel should scream: **"This is the raw data they didn't want you to see."**
