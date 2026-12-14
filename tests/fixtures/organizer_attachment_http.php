<?php
declare(strict_types=1);
// Synthetic, loopback-only SAPI acceptance; never use as an application route.
if (PHP_SAPI!=='cli-server'||($_SERVER['REMOTE_ADDR']??null)!=='127.0.0.1') {http_response_code(404);exit;}
foreach (['Event/OrganizerRsvpCsv','Event/OrganizerWishlistCsv','Sharing/OrganizerCalendar','Http/OrganizerRouter'] as $file) require_once __DIR__.'/../../src/'.$file.'.php';
use Celebritte\Http\{OrganizerResponse,OrganizerEmitter};
$response=match($_SERVER['REQUEST_URI']??''){
    '/calendar'=>OrganizerResponse::calendar("BEGIN:VCALENDAR\r\nEND:VCALENDAR\r\n"),
    '/event-calendar'=>OrganizerResponse::eventCalendar("BEGIN:VCALENDAR\r\nEND:VCALENDAR\r\n"),
    '/rsvp'=>OrganizerResponse::rsvpCsv("invitation_id,status\r\nid:fixture,pending\r\n"),
    '/wishlist'=>OrganizerResponse::wishlistCsv("wishlist_id,title\r\nid:fixture,\"text:Libro\"\r\n"),
    '/json'=>OrganizerResponse::json(['result'=>'OK']),
    '/method'=>OrganizerResponse::error(405,'GET'),
    '/denied'=>OrganizerResponse::error(404),
    default=>OrganizerResponse::error(503),
};
OrganizerEmitter::emit($response);
