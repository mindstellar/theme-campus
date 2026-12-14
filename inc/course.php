<?php
/*
 * This file is part of Campus, a Shopclass (Mindstellar) theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

// What the LMS plugin says about a product (ext.lms.course), shaped for the card and the course page.

/**
 * The course facts of an API listing, or null when the plugin is off or the product is not a course.
 *
 * @param array<string,mixed> $listing
 *
 * @return array<string,mixed>|null
 */
function campus_course(array $listing): ?array
{
    $ext   = is_array($listing['ext'] ?? null) ? $listing['ext'] : [];
    $facts = is_array($ext['lms']['course'] ?? null) ? $ext['lms']['course'] : (is_array($ext['lms'] ?? null) ? $ext['lms'] : null);

    return is_array($facts) && !empty($facts['is_course']) ? $facts : null;
}

/**
 * A whole number of 0 or more from a course fact; anything else is 0.
 */
function campus_course_int(mixed $value): int
{
    return is_int($value) && $value > 0 ? $value : 0;
}

/**
 * The teacher's name on a course, trimmed; '' when none is set.
 *
 * @param array<string,mixed>|null $course
 */
function campus_course_teacher(?array $course): string
{
    return is_string($course['teacher'] ?? null) ? trim($course['teacher']) : '';
}

/**
 * The address of the teacher's page on this site, or '' when the course has none (an admin's course, or a link to another site).
 *
 * @param array<string,mixed>|null $course
 */
function campus_course_teacher_url(?array $course): string
{
    return campus_own_url($course['teacher_url'] ?? null);
}

/**
 * The teacher's headline or about text from a course (`teacher_headline`, `teacher_about`), trimmed; '' when none.
 *
 * @param array<string,mixed>|null $course
 */
function campus_course_teacher_text(?array $course, string $key): string
{
    return is_string($course[$key] ?? null) ? trim($course[$key]) : '';
}

/**
 * "3 h 40 min" for a number of seconds, rounded up to the minute; '' for none.
 */
function campus_duration(int $seconds): string
{
    if ($seconds < 1) {
        return '';
    }
    $minutes = (int) ceil($seconds / 60);
    $hours   = intdiv($minutes, 60);
    $minutes %= 60;
    if ($hours < 1) {
        /* translators: %d: minutes */
        return sprintf(__('%d min', 'campus'), $minutes);
    }

    /* translators: 1: hours, 2: minutes */
    return $minutes === 0 ? sprintf(__('%d h', 'campus'), $hours) : sprintf(__('%1$d h %2$d min', 'campus'), $hours, $minutes);
}

/**
 * A count with the page language's thousands separators when the intl extension is there.
 */
function campus_count(int $n): string
{
    if (class_exists('NumberFormatter')) {
        $out = (new NumberFormatter(str_replace('-', '_', (string) osc_current_user_locale()), NumberFormatter::DECIMAL))->format($n);
        if (is_string($out) && $out !== '') {
            return $out;
        }
    }

    return number_format($n);
}

/**
 * An address on this site, or '' for any other value. Plugin links are only followed here.
 */
function campus_own_url(mixed $url): string
{
    $url  = is_string($url) ? trim($url) : '';
    $base = (string) osc_base_url();
    if ($url === '' || $base === '' || preg_match('/[\x00-\x20\x7f"<>\\\\]/', $url) === 1) {
        return '';
    }

    return stripos($url, rtrim($base, '/') . '/') === 0 ? $url : '';
}

/**
 * The "21 lessons · 3 h 40 min" line of a course card; '' when the course has no lesson yet.
 *
 * @param array<string,mixed> $course
 */
function campus_course_meta(array $course): string
{
    $lessons = campus_course_int($course['lessons'] ?? null);
    if ($lessons < 1) {
        return '';
    }
    $parts = [sprintf(_n('%d lesson', '%d lessons', $lessons, 'campus'), $lessons)];
    $time  = campus_duration(campus_course_int($course['seconds'] ?? null));
    if ($time !== '') {
        $parts[] = $time;
    }

    return implode(' · ', $parts);
}

/**
 * The "This course includes" lines, each an icon name and a text. Empty when there is nothing to say.
 *
 * @param array<string,mixed> $course
 *
 * @return array<int,array{0:string,1:string}>
 */
function campus_course_includes(array $course): array
{
    $rows    = [];
    $lessons = campus_course_int($course['lessons'] ?? null);
    $quizzes = campus_course_int($course['quizzes'] ?? null);
    $time    = campus_duration(campus_course_int($course['seconds'] ?? null));
    if ($lessons > 0) {
        $rows[] = ['lessons', sprintf(_n('%d lesson', '%d lessons', $lessons, 'campus'), $lessons)];
    }
    if ($time !== '') {
        /* translators: %s: a length such as "3 h 40 min" */
        $rows[] = ['time', sprintf(__('%s of video and reading', 'campus'), $time)];
    }
    $files = campus_course_int($course['files'] ?? null);
    if ($files > 0) {
        $rows[] = ['file', sprintf(_n('%d practice file', '%d practice files', $files, 'campus'), $files)];
    }
    if ($quizzes > 0) {
        $rows[] = ['quiz', sprintf(_n('%d short quiz', '%d short quizzes', $quizzes, 'campus'), $quizzes)];
    }
    if (($course['certificate'] ?? false) === true) {
        $rows[] = ['award', __('Certificate when you finish', 'campus')];
    }

    return $rows;
}
