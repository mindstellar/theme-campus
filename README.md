# Campus

A Shopclass theme for selling online courses. Clean page, a dark green band for course chrome, light and dark schemes. It reads its data from the Shopclass API. Made to work with the LMS plugin, and works as a plain shop without it.

![Campus home page](screenshot.png)

## Requirements

- Shopclass 7.2.0.beta2 or later, in shop mode
- PHP 8.2 or later
- Recommended plugins: `lms` 1.0.0-beta3 or later, `digital-goods` 2.5.0 or later

## Install

1. Download `campus_X.Y.Z.zip` from the [releases](https://github.com/mindstellar/theme-campus/releases).
2. Go to **Appearance → Manage themes** and upload the zip.
3. Click **Activate**.

Or copy this folder to `oc-content/themes/campus/`. There is no build step.

## Set up

Go to **Appearance → Campus**:

- **Colour scheme**: follow the visitor's device, light or dark.
- **Logo** and **Logo on dark**. Without a logo, the school name shows.
- **Announcement bar**: one short line above the header. Leave it empty to hide the bar.
- **Footer note**: one short line under the footer logo.

## Home page

Go to **Appearance → Customise**. The home page is a list of sections you can edit, move, hide or add:

- **Hero**: heading, text, photo and the course search. Put `*stars*` around the words to highlight. Give a course's product number to show its first lessons on a card over the photo (needs the LMS plugin).
- **Featured courses**: products marked premium on the Products list, the newest, or the product numbers you pick; 4 to 8 cards. A product's number is the one after `id=` in its edit address.
- **All courses**: topic chips and a grid of the newest courses.
- **Teacher row**: up to six teachers, each with a name, a line, a short text and a photo.
- **Promise**: three short columns.
- Core's **Rich text** and **Image and text** blocks.

The preview updates text as you type. A new install, and an update on a home page with no section, gets the first five.

## Teachers

A course taught by a user with a teacher page names that teacher and links to the page. On the course page **Your teacher** shows their headline, text and photo, with a link to all their courses. On a course card the title and the teacher are two separate links.

A course an admin made names its teacher in **Plugins → LMS → Courses**. When that name matches a teacher in the Teacher row, the course page shows the photo, line and text under **Your teacher**. Without a match it shows the name only. The photo is loaded as uploaded, so a square of about 300px is enough.

## With the LMS plugin

- **Course card**: the teacher and a "21 lessons · 3 h 40 min" line.
- **Course page**: the band shows the rating, the student count and the teacher. The buy box shows Enrol for free, Sign in to enrol or Continue learning. A course whose product price is 0 is free, and its page has no cart button, stock line or options. The box also has a "Watch a free lesson" link when the course has a preview lesson, and what the course includes, practice files among them. Below: What you will learn, Course content, About, Your teacher and reviews.
- **Home**: a signed-in student sees a Continue strip with the next lesson of each course.
- **My courses**: in the account menu, with tabs for In progress, Completed and Access ended.
- **Lesson**: a focus layout without the site header and footer, with the course outline at the side. A quote in the lesson text is drawn as a tip box.
- **Locked lesson**: the date it opens, a link to the next open lesson and the sections still waiting.
- **Quiz**: the same focus layout, one question at a time, then a result page with the score and the pass mark.
- **Certificate**: a completed course gives a certificate that prints on one A4 page, and a public page where anyone with the link can check it.

Without the LMS plugin the same pages work as a plain shop.

## Teacher area

With Shopclass 7.2 and LMS 1.0.0-beta3 or later, a user with the Teacher role gets a **Teaching** group in the account menu: **Teaching**, **Courses I teach**, **Students** and **Earnings**. Campus styles the dashboard and its teacher page card, course list, details, outline, lesson and quiz editors (with the lesson files card), the students page, the earnings page and review notices. Their stylesheet, `css/teach.css`, loads only on those pages. The public teacher page at `learn/teacher/{username}` has its own, `css/teacher.css`.

This is not the **Teacher row** on the home page, which lists teachers you type in yourself.

## Shop

- **Guest checkout** (Shopclass 7.2+, when the shop allows it): core prints the sign-in line, the e-mail field, the account notice and the security check; Campus places and styles them. The order link opens core's guest order page inside Campus's header and footer. A cart that needs an account (such as a course) shows the notice instead of Place order.
- **Returns** (Shopclass 7.2+, when the shop sets return days): the order card shows "Ask to return", the return status and the return window. Core draws the form and the status block; Campus places and styles them.

## Right-to-left

Every sheet uses logical properties, so a right-to-left language mirrors the layout with no extra setting.

## Ported code

Two parts started as copies of the Aisle theme. A fix in one theme should be copied to the other.

- Cart, checkout and order pages (`cart/`, `js/campus-cart.js`, `js/campus-checkout.js`, `js/campus-orders.js`): theme-aisle `60a04b3`, with guest checkout and returns from `165909e`.
- Customise sections and live preview (`sections.php`, `js/campus-preview.js`): theme-aisle `26f0b11` (Aisle 1.4.1).

## Develop

```
npm ci
npm run i18n   # rebuild languages/campus.pot
./tests/run.sh
```
