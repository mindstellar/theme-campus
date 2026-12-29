# Changelog

## Unreleased

### Changed
- Share tags and JSON-LD come from Shopclass 7.3; the theme no longer prints its own. Requires Shopclass 7.3.0.
- `common/jsonld.php` is gone. A child theme with its own `common/head-seo.php` must stop loading it.
- The newsletter form of the Shop emails plugin has the theme’s look.
- Cards and the buy box load the photo size that fits the screen. The theme suggests 16:9 photo sizes.

## 1.0.0

### Changed
- First stable release.
- No second set of language links on Shopclass 7.3.

## 1.0.0-beta5

### Fixed
- Adding the same course twice keeps one seat in the cart.
- The lesson player’s home link has an accessible name on phones.
- Course pages show the teacher’s profile photo in shop mode.

## 1.0.0-beta4

### Changed
- Links and forms keep the visitor's language on Shopclass 7.3 and later.
- Requires Shopclass 7.2.0.beta2 and recommends LMS 1.0.0-beta3 or later.
- Account pages share the grouped menu, with a Menu row on phones.
- Role requests open across the full row and hide the Ask button while open.
- Teacher names and the words “Taught by” translate together.
- Formatted course descriptions keep the spacing between paragraphs and lists.

### New
- Teachers can manage courses and arrange lessons from the Teaching menu.
- Lesson and quiz editors show review notices and ask before changing a live course.
- Teachers can attach lesson files and see each student's progress.
- Course cards and course pages link to the teacher's photo, profile and courses.
- Teachers can open Earnings from the account menu.
- Guests can check out and open their order by link. Courses require sign-in.
- Order cards show the return window, request button and status.

### Fixed
- Course forms fit beside the account menu.
- Lesson and quiz buttons stay together on phones.
- Earnings totals line up with course cards on phones.
- Guest order pages show one check mark per account benefit.
- Pay and cancel actions use the shop's order controls.

## 1.0.0-beta3

Checkout works for orders that cost nothing.

### Fixed
- Checkout asks for no payment method when the total is 0 (needs Shopclass 7.1.7).

## 1.0.0-beta2

Free courses show one clear button.

### Fixed
- A free or owned course with options shows its enrol or Continue button only, without the option picker.
- "What you will learn" shows HTML code as it was typed.

## 1.0.0-beta1

First public beta. A course-shop theme for the LMS plugin: course catalogue, course page, lesson view, quizzes and certificates, with Customise sections, in light and dark.

## 0.6.1

### Fixed
- Checkout with scripts off no longer puts your address in the page address, and Place order waits for the checkout script.
- The cart is saved to your account again, and cleared when you sign out or another account signs in.
- The total includes the payment method's fee before you can place the order.
- An item added while the cart was being priced is no longer dropped.
- The search icon on phones opens the search field.
- Show more reviews works with friendly URLs off.
- Date and date range details show as dates, without a PHP warning.

## 0.6.0

### New
- Home page sections in **Appearance → Customise**: hero, featured courses, all courses, teacher row and promise.
- Announcement bar above the header.
- Course page: "This course includes" in the buy box, "Watch a free lesson", the teacher, the student count, "What you will learn" and "Your teacher".
- Course cards show the teacher and the lessons and length line.
- Lesson pages: type icons on rows, lock icons and the next open lesson link on a locked lesson, and a quote in lesson text drawn as a tip box.
- Right-to-left languages: every page mirrors.
- Hero: a card over the photo with the first lessons of a course you pick.
- Featured courses: a line of text under the heading.
- Ratings draw half stars.
- Until you build the main menu, Explore and the footer list only topics that hold a course.

### Changed
- Needs LMS 0.6.0 for the teacher, student count, free lesson link and "What you will learn".
- An empty topic says so, and the empty shop leads an admin to **Plugins → LMS → Courses**.
- The home page, catalogue and course page load less CSS.

### Fixed
- Lesson text has paragraph, heading and list spacing.
- The empty shop panel is no longer squeezed by the cart drawer's styles.
- The hero highlight is muted on a dark device when the scheme is System.
- The line under a course title ends at a full sentence, and About keeps its paragraphs.
- A teacher whose name holds `&` gets their photo and text on the course page.
- The home page loads its hero photo first.
- Lesson page: Done and Next lesson sit beside the title, and the play button stays light in the dark scheme.

### For developers
- Every sheet uses logical properties only; `tests/tokens.php` checks all of them.
- `CAMPUS_CARD_FIELDS` asks the API for `ext`.
- CI runs on PHP 8.2 and 8.5, and a release runs the tests before the zip is built.

## 0.5.0

### New
- Certificate: a paper-look sheet with Print and Copy check link, on a page without the site header and footer.
- Certificate check: a card that says Valid certificate or No longer valid, in light and dark.
- A Certificate button on completed courses in My courses and on the course page.

### Changed
- Needs LMS 0.5.0 for certificates.

## 0.4.0

### New
- Quizzes: one question at a time with step marks, framed answers and letter keys, in light and dark.
- Quiz result: Passed, Not passed or No attempts left, with a score bar, the pass line and your answers.

### Changed
- Needs LMS 0.4.0 for quizzes.

## 0.3.0

### New
- My courses sits in the account layout, with tabs, progress cards and the Completed and Access ended states.
- The buy box shows how many lessons you have done, and Review lessons once the course is completed.
- Signed-in home: the Continue cards show the next lesson and a progress bar, with a link to all your courses.

### Changed
- The student's course page shows the progress bar, ticks and the Completed line in the account look.
- Needs LMS 0.3.0 for progress; with an older version the pages show no counts.

### Fixed
- The "You are enrolled" and "Out of stock" notes in the buy box were hard to read.
- The icons of "This course includes" and the course content list drew as plain squares and circles.

## 0.2.0

### New
- Course page shows Enrol for free, Sign in to enrol or Continue learning when the LMS plugin is on.
- Signed-in home shows the Continue strip with a short greeting.

### Changed
- The course box and syllabus from the LMS plugin are styled to match the theme.

## 0.1.0

### New
- First release: header with Explore menu, search and account menu, footer, light and dark schemes, and styled sign-in, account and static pages.
