<?php
# agc_ui.php - shared markup helpers of the Tailwind skin of the agent screen
#
# Included by vicidial.php and by vdc_chat_display.php (the customer chat iframe
# writes the pause/dial buttons of the parent agent screen).
# Needs _QXZ() from functions.php to be loaded first.
# The styles are in css/tailwind.src.css (compiled to css/tailwind.css).

### Agent screen buttons (Tailwind skin)
# agc_btn() returns the markup of one agent screen button. It replaces the old
# <img src="./images/vdc_LB_*.gif"> and vdc_XB_*.gif button pictures: it is called
# with the same GIF file name so every place that used to print the image (PHP,
# HTML and the javascript strings) keeps working the same way.
# The output only uses single quotes, so it is safe inside javascript "..." strings.
# The pixel size of the old image is kept because the screen layers are positioned in pixels.
function agc_btn($gif, $alt='', $valign_middle=0)
	{
	# base name => array(label, tone, width, height)
	static $buttons = array(
		'LB_active' =>					array('YOU ARE ACTIVE','ready',145,18),
		'LB_paused' =>					array('YOU ARE PAUSED','paused',145,18),
		'LB_blank' =>					array('','blank',145,18),
		'LB_dialnextnumber' =>			array('DIAL NEXT NUMBER','go',145,18),
		'LB_hangupcustomer' =>			array('HANGUP CUSTOMER','danger',145,16),
		'LB_parkcall' =>				array('PARK CALL','hold',145,16),
		'LB_grabparkedcall' =>			array('GRAB PARKED CALL','hold',145,16),
		'LB_ivrparkcall' =>				array('IVR PARK CALL','hold',145,16),
		'LB_grabivrparkcall' =>			array('GRAB IVR PARK CALL','hold',145,16),
		'LB_transferconf' =>			array('TRANSFER - CONF','xfer',145,16),
		'LB_quickxfer' =>				array('QUICK TRANSFER','xfer',145,16),
		'LB_customxfer' =>				array('CUSTOM TRANSFER','xfer',145,16),
		'LB_requeue_call' =>			array('RE-QUEUE CALL','hold',145,16),
		'LB_webform' =>					array('WEB FORM','plain',145,16),
		'LB_webform_two' =>				array('WEB FORM 2','plain',145,16),
		'LB_webform_three' =>			array('WEB FORM 3','plain',145,16),
		'LB_senddtmf' =>				array('SEND DTMF','plain',93,18),
		'LB_startrecording' =>			array('START RECORDING','rec',145,16),
		'LB_stoprecording' =>			array('STOP RECORDING','recording',145,16),
		'LB_startrecording_alt' =>		array('NOT RECORDING','danger',145,16),
		'LB_stoprecording_alt' =>		array('RECORDING','go',145,16),
		'LB_startrecording_altx2' =>	array('NOT RECORDING','danger',145,32),
		'LB_stoprecording_altx2' =>		array('RECORDING','go',145,32),
		'LB_mute_recording_AVAILABLE' => array('MUTE RECORDING','rec',145,16),
		'LB_mute_recording' =>			array('MUTE RECORDING','rec',145,16),
		'LB_mute_recording_ON' =>		array('RECORDING MUTED!','danger',145,16),
		'XB_header' =>					array('TRANSFER CONFERENCE FUNCTIONS:','label',233,14),
		'XB_number' =>					array('NUMBER TO CALL:','label',114,14),
		'XB_channel' =>					array('CHANNEL:','label',68,14),
		'XB_seconds' =>					array('SECONDS:','label',68,14),
		'XB_contactsbutton' =>			array('CONTACTS','xfer',70,16),
		'XB_presetsbutton' =>			array('PRESETS','xfer',70,16),
		'XB_ammessage' =>				array('VM','xfer',36,16),
		'XB_blindtransfer' =>			array('BLIND TRANSFER','xfer',137,16),
		'XB_dialwithcustomer' =>		array('DIAL WITH CUSTOMER','xfer',144,16),
		'XB_parkcustomerdial' =>		array('PARK CUSTOMER DIAL','xfer',147,16),
		'XB_hangupxferline' =>			array('HANGUP XFER LINE','danger',137,16),
		'XB_hangupbothlines' =>			array('HANGUP BOTH LINES','danger',140,16),
		'XB_leave3waycall' =>			array('LEAVE 3-WAY CALL','xfer',137,16),
		'XB_localcloser' =>				array('LOCAL CLOSER','xfer',107,16),
		'XB_hotkeysactive' =>			array('HOT KEYS ACTIVE','paused',137,32),
		'XB_parkxferline_ON' =>			array('PARK XFER CALL','hold',145,16),
		'XB_parkxferline' =>			array('PARK XFER CALL','hold',145,16),
		'XB_parkxferline_GRAB' =>		array('GRAB PARKED XFER','hold',145,16),
		'volume_up' =>					array('VOLUME UP','volup',28,15),
		'volume_down' =>				array('VOLUME DOWN','voldown',28,15),
		'volume_MUTE' =>				array('MUTE','mute',52,15),
		'volume_UNMUTE' =>				array('UNMUTE','unmute',52,15),
		);

	$name = preg_replace('/^vdc_|\.gif$/','',$gif);
	$off=0;
	if (preg_match('/_OFF$|_off$|_DISABLED$/',$name))
		{$off=1;   $name = preg_replace('/_OFF$|_off$|_DISABLED$/','',$name);}
	$stereo='';
	if (preg_match('/^LB_ST/',$name))
		{$stereo='((&bull;)) ';   $name = preg_replace('/^LB_ST/','LB_',$name);}

	if (isset($buttons[$name]))
		{$label=$buttons[$name][0];   $tone=$buttons[$name][1];   $width=$buttons[$name][2];   $height=$buttons[$name][3];}
	else
		{$label=$alt;   $tone='plain';   $width=145;   $height=16;}
	if ( ($name == 'XB_hotkeysactive') and ($off > 0) ) {$label='HOT KEYS INACTIVE';}
	if ($off > 0) {$tone='off';}

	if (strlen($label) > 0) {$label = _QXZ("$label");}
	$label = preg_replace('/\\\\/','',htmlspecialchars($label, ENT_QUOTES));
	$class = "agc-btn agc-btn-$tone";
	if ($tone == 'label') {$class = 'agc-btn-caption';}
	if ($height > 20) {$class .= ' agc-btn-tall';}
	if ($valign_middle > 0) {$class .= ' agc-btn-mid';}
	# volume arrows: the label is only a tooltip, the arrow is drawn by the stylesheet
	if ( ($tone == 'volup') or ($tone == 'voldown') or ( ($off > 0) and (preg_match('/^volume_/',$name)) ) )
		{
		$arrow = (preg_match('/down/',$name)) ? 'voldown' : 'volup';
		$class = "agc-btn agc-btn-vol agc-btn-$arrow";
		if ($off > 0) {$class .= ' agc-btn-off';}
		return "<span class='$class' style='width:".$width."px;height:".$height."px' title='$label'></span>";
		}

	return "<span class='$class' style='width:".$width."px;height:".$height."px' title='$label'>$stereo$label</span>";
	}

# Empty state of a tab frame (form, email, customer chat, internal chat): a
# complete small page, shown until there is something to load in the frame.
function agc_frame_empty($title, $text='')
	{
	$title = htmlspecialchars($title, ENT_QUOTES);
	$text = htmlspecialchars($text, ENT_QUOTES);
	$css_v = @filemtime(dirname(__FILE__).'/css/tailwind.css');
	return "<!DOCTYPE html>\n<html>\n<head>\n<meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\" />\n<link rel=\"stylesheet\" type=\"text/css\" href=\"css/tailwind.css?v=$css_v\" />\n</head>\n<body class=\"agc-frame agc-frame-empty\">\n<div class=\"agc-empty\"><p class=\"agc-empty-title\">$title</p><p class=\"agc-empty-text\">$text</p></div>\n</body>\n</html>\n";
	}
?>
