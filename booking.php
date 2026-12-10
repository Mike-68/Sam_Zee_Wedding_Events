<?php
require 'config.php';

$success = false;
$error = '';
$eventTypes = ['Wedding', 'Engagement', 'Birthday', 'Anniversary', 'Corporate event', 'Private function', 'Radio / media activity', 'Other'];
$serviceOptions = ['DJ services', 'Event decoration', 'Sound system', 'Stage and lighting', 'Event coordination'];
$form = [
    'full_name' => '',
    'phone' => '',
    'email' => '',
    'event_type' => '',
    'event_date' => '',
    'venue' => '',
    'guest_count' => '',
    'budget' => '',
    'message' => '',
];
$selectedServices = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $key => $value) {
        $form[$key] = trim((string)($_POST[$key] ?? ''));
    }

    $name = $form['full_name'];
    $phone = $form['phone'];
    $email = $form['email'];
    $eventType = $form['event_type'];
    $eventDate = $form['event_date'];
    $guestCount = $form['guest_count'];
    $submittedServices = $_POST['services'] ?? [];

    if ($name === '' || $phone === '' || $eventType === '') {
        $error = 'Please complete your name, phone number and event type.';
    } elseif (strlen($name) > 150 || strlen($phone) > 40 || strlen($email) > 160) {
        $error = 'One or more contact fields exceed the allowed length.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!in_array($eventType, $eventTypes, true)) {
        $error = 'Choose a supported event type.';
    } elseif ($eventDate !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)
        || !checkdate((int)substr($eventDate, 5, 2), (int)substr($eventDate, 8, 2), (int)substr($eventDate, 0, 4)))) {
        $error = 'Enter a valid event date.';
    } elseif ($guestCount !== '' && (!filter_var($guestCount, FILTER_VALIDATE_INT) || (int)$guestCount < 1)) {
        $error = 'Enter a guest count of at least one, or leave it blank.';
    } elseif (!is_array($submittedServices)) {
        $error = 'Choose services from the available options.';
    } else {
        foreach ($submittedServices as $service) {
            if (!is_string($service) || !in_array($service, $serviceOptions, true)) {
                $error = 'Choose services from the available options.';
                break;
            }
        }
    }

    if (is_array($submittedServices)) {
        $selectedServices = array_values(array_intersect($serviceOptions, $submittedServices));
    }

    if (!$error) {
        try {
            $q = db()->prepare('INSERT INTO bookings(full_name,phone,email,event_type,event_date,venue,guest_count,services,budget,message,media_path) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([
                $name,
                $phone,
                $email !== '' ? $email : null,
                $eventType,
                $eventDate !== '' ? $eventDate : null,
                $form['venue'],
                $guestCount !== '' ? (int)$guestCount : null,
                implode(', ', $selectedServices),
                $form['budget'],
                $form['message'],
                null,
            ]);
            $success = true;
        } catch (PDOException $saveError) {
            error_log('Booking submission failed: ' . $saveError->getMessage());
            $error = 'We could not submit your request right now. Please call us directly.';
        }
    }
}

$page_title = 'Book Your Event';
?>
<!doctype html>
<html lang="en">
<head><?php include 'partials/head.php'; ?></head>
<body>
<?php include 'partials/nav.php'; ?>
<section class="page-hero page-hero--booking">
  <div class="container">
    <span class="eyebrow">TELL US WHAT YOU'RE PLANNING</span>
    <h1>Let's plan your <em>event.</em></h1>
    <p>Share a few details and our team will contact you to discuss availability and requirements.</p>
  </div>
</section>
<section class="section">
  <div class="container form-layout">
    <div>
      <span class="eyebrow">BOOKING REQUEST</span>
      <h2>Your occasion starts here.</h2>
      <p>Submitting this form is an inquiry, not a confirmed booking. We will contact you to discuss the details.</p>
      <div class="contact-mini">
        <b>Call us</b><a href="tel:0911122654">0911 122 654</a><a href="tel:0969000006">0969 000 006</a>
        <b>Email</b><a href="mailto:samuelzekariyas3@gmail.com">samuelzekariyas3@gmail.com</a>
      </div>
    </div>
    <form class="form-card" method="post">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <?php if($success): ?><div class="notice success">Thank you! Your event inquiry has been received. We will contact you soon.</div><?php elseif($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
      <div class="form-row">
        <label>Full name *<input required maxlength="150" name="full_name" value="<?=e($form['full_name'])?>"></label>
        <label>Phone number *<input required maxlength="40" name="phone" type="tel" value="<?=e($form['phone'])?>"></label>
      </div>
      <div class="form-row">
        <label>Email<input type="email" maxlength="160" name="email" value="<?=e($form['email'])?>"></label>
        <label>Event type *
          <select name="event_type" required>
            <option value="">Select event</option>
            <?php foreach($eventTypes as $eventTypeOption): ?><option value="<?=e($eventTypeOption)?>" <?=$form['event_type']===$eventTypeOption?'selected':''?>><?=e($eventTypeOption)?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="form-row">
        <label>Event date<input type="date" name="event_date" min="<?=date('Y-m-d')?>" value="<?=e($form['event_date'])?>"></label>
        <label>Venue / location<input maxlength="255" name="venue" placeholder="Venue or area" value="<?=e($form['venue'])?>"></label>
      </div>
      <div class="form-row">
        <label>Estimated guests<input type="number" min="1" name="guest_count" value="<?=e($form['guest_count'])?>"></label>
        <label>Estimated budget<input maxlength="100" name="budget" placeholder="Optional" value="<?=e($form['budget'])?>"></label>
      </div>
      <fieldset>
        <legend>Services you are interested in</legend>
        <div class="check-grid">
          <?php foreach($serviceOptions as $service): ?><label class="check"><input type="checkbox" name="services[]" value="<?=e($service)?>" <?=in_array($service, $selectedServices, true)?'checked':''?>> <?=e($service)?></label><?php endforeach; ?>
        </div>
      </fieldset>
      <label>Tell us more<textarea name="message" rows="4" placeholder="Share your event vision, schedule or special requirements..."><?=e($form['message'])?></textarea></label>
      <button class="btn btn-gold full" type="submit">Send Booking Inquiry</button>
      <small class="form-note">Your details will only be used to respond to this inquiry.</small>
    </form>
  </div>
</section>
<?php include 'partials/footer.php'; ?>
</body>
</html>
