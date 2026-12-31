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
		return "<span class='$class' style='width:".$width."px;height:".$height."px' title='$label' role='img' aria-label='$label'></span>";
		}

	return "<span class='$class' style='width:".$width."px;height:".$height."px' title='$label'>$stereo$label</span>";
	}

# Kind of outcome of a status, for the disposition screen: returns one entry of
# a javascript object. $row is a row of the status queries of vicidial.php:
# status, name, scheduled_callback, selectable, min_sec, max_sec, sale,
# human_answered, customer_contact.
function agc_status_group($row)
	{
	$group='nocontact';
	if ( ($row[7] == 'Y') or ($row[8] == 'Y') ) {$group='talk';}
	if ($row[2] == 'Y') {$group='callback';}
	if ($row[6] == 'Y') {$group='sale';}
	return "'$row[0]':'$group',";
	}

# Empty state of a tab frame (form, email, customer chat, internal chat): a
# complete small page, shown until there is something to load in the frame.
function agc_frame_empty($title, $text='')
	{
	$title = htmlspecialchars($title, ENT_QUOTES);
	$text = htmlspecialchars($text, ENT_QUOTES);
	$css_v = @filemtime(dirname(__FILE__).'/css/tailwind.css');
	return "<!DOCTYPE html>\n<html>\n<head>\n<meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\" />\n<link rel=\"stylesheet\" type=\"text/css\" href=\"css/tailwind.css?v=$css_v\" />\n".agc_theme_head()."</head>\n<body class=\"agc-frame agc-frame-empty\">\n<div class=\"agc-empty\"><p class=\"agc-empty-title\">$title</p><p class=\"agc-empty-text\">$text</p></div>\n</body>\n</html>\n";
	}
### Web phone
# agc_softphone_url() picks the web phone when the user group sets no URL of its
# own: the one in agc/softphone if the system Webphone URL is empty or points to
# ViciPhone, otherwise that URL (another web phone chosen by the administrator).
# $enabled: the $agc_softphone option, $agc_dir: address of the agc folder.
function agc_softphone_url($system_url, $enabled, $agc_dir)
	{
	if ( ($enabled != '1') or (!file_exists(dirname(__FILE__).'/softphone/index.html')) ) {return $system_url;}
	if ( (strlen($system_url) > 5) and (!preg_match('/viciphone/i',$system_url)) ) {return $system_url;}
	# behind a proxy that ends the https connection PHP only sees http, and the
	# browser would block the frame
	if ( (getenv('HTTPS') == 'on') or (getenv('HTTP_X_FORWARDED_PROTO') == 'https') )
		{$agc_dir = preg_replace('/^http:/i','https:',$agc_dir);}
	return $agc_dir.'softphone/index.html';
	}

function agc_is_softphone($url)
	{
	return (bool) preg_match('/\/softphone\/(index\.html)?$/i',$url);
	}

### Theme (dark mode and accent colour)
# agc_accent() turns the menu_background of a vicidial_screen_colors entry into
# the accent colour of the skin: it returns 'rrggbb', darkened until white text
# on it reaches a 4.5:1 contrast, or '' when the value is not a colour.
function agc_accent($hex)
	{
	$hex = strtolower(preg_replace('/[^0-9a-fA-F]/','',$hex));
	if (strlen($hex) == 3) {$hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];}
	if (strlen($hex) != 6) {return '';}
	$rgb = array(hexdec(substr($hex,0,2)), hexdec(substr($hex,2,2)), hexdec(substr($hex,4,2)));
	$tries=0;
	while ($tries < 40)
		{
		$lum=0;   $weights = array(0.2126,0.7152,0.0722);
		foreach ($rgb as $i => $channel)
			{
			$c = $channel / 255;
			$c = ($c <= 0.03928) ? ($c / 12.92) : pow((($c + 0.055) / 1.055), 2.4);
			$lum += ($weights[$i] * $c);
			}
		if ((1.05 / ($lum + 0.05)) >= 4.5) {break;}
		foreach ($rgb as $i => $channel) {$rgb[$i] = (int) floor($channel * 0.92);}
		$tries++;
		}
	return sprintf('%02x%02x%02x',$rgb[0],$rgb[1],$rgb[2]);
	}

# agc_theme_head() returns the <script> that every page of the skin prints in
# its <head>, before the first paint. It puts the classes "agc-dark" and
# "agc-accent" on <html> from what the browser remembers (localStorage) and
# defines agc_theme_toggle(), the function of the light/dark switch.
# $accent: 'rrggbb' to set the accent colour, '' to clear it (the agent screen
#          does one or the other on every load), null to only read it (the tab
#          frames and the chat window, which do not read the screen colours).
# The output has no double quotes, so it can be used inside a PHP "..." echo.
function agc_theme_head($accent=null)
	{
	$set='';
	if ($accent !== null)
		{
		$accent = preg_replace('/[^0-9a-f]/','',$accent);
		if (strlen($accent) == 6) {$set = "s.setItem('agc_accent','$accent');";}
		else {$set = "s.removeItem('agc_accent');";}
		}
	return "<script type='text/javascript'>\n"
		."(function(){var d=document.documentElement,s=null;try{s=window.localStorage;$set}catch(e){s=null;}\n"
		."function get(k){try{return s?s.getItem(k):null;}catch(e){return null;}}\n"
		."function apply(doc){var h=doc.documentElement,a=get('agc_accent'),c=(' '+h.className+' ').replace(/ agc-(dark|accent) /g,' ');\n"
		."if(get('agc_theme')=='dark'){c+=' agc-dark';}\n"
		."if(a&&/^[0-9a-f]{6}$/.test(a)){c+=' agc-accent';h.style.setProperty('--agc-accent','#'+a);}else{h.style.removeProperty('--agc-accent');}\n"
		."h.className=c.replace(/^ +| +$/g,'').replace(/ +/g,' ');}\n"
		."function all(w){try{apply(w.document);}catch(e){return;}for(var i=0;i<w.frames.length;i++){all(w.frames[i]);}}\n"
		."apply(document);\n"
		."window.agc_theme_toggle=function(){var dark=(get('agc_theme')=='dark');try{if(s){s.setItem('agc_theme',dark?'light':'dark');}}catch(e){}\n"
		."if(!s){d.className=dark?d.className.replace(/ ?agc-dark/,''):d.className+' agc-dark';return false;}\n"
		."all(window);return false;};\n"
		# Browsers without the :has() selector (Firefox before 121): the classes below
		# stand in for it, see tools/agc-css-fallback.js. Current browsers skip this.
		."var nohas=false;try{nohas=!CSS.supports('selector(:has(*))');}catch(e){nohas=true;}\n"
		."if(nohas){var sw=function(el,name,on){if(!el){return;}var has=(' '+el.className+' ').indexOf(' '+name+' ')>=0;if(on&&!has){el.className+=' '+name;}if(!on&&has){el.className=(' '+el.className+' ').replace(' '+name+' ',' ').replace(/^ +| +$/g,'');}};\n"
		."var shown=function(el){return !!el&&el.style.visibility!='hidden';};\n"
		."var mirror=function(){var b=document.body;if(!b){return;}var app=document.querySelector('.agc-app'),i,k;\n"
		."sw(b,'agc-h-app',!!app);sw(b,'agc-h-login',!!document.querySelector('.agc-login'));sw(b,'agc-h-login-plain',!!document.querySelector('.agc-login-plain'));sw(b,'agc-h-2fa',!!document.querySelector('.agc-2fa-title'));\n"
		."if(!app){return;}\n"
		."for(i=0;i<app.children.length;i++){var c=app.children[i],m=false;if(c.tagName=='SPAN'){for(k=0;k<c.children.length;k++){var t=c.children[k];if(t.tagName=='TABLE'&&/(^| )agc-modal( |$)/.test(t.className)&&!/(^| )agc-modal-plain( |$)/.test(t.className)){m=true;}}sw(c,'agc-h-modal',m);}}\n"
		."var bp=document.getElementById('BannerPanel');sw(app,'agc-h-banner',!!bp&&bp.parentNode==app&&!!bp.firstElementChild&&bp.firstElementChild.tagName=='TABLE');\n"
		."var wp=document.getElementById('webphoneSpan');sw(app,'agc-h-side',shown(document.getElementById('AgentViewSpan'))||(shown(wp)&&wp.style.overflow!='hidden'));\n"
		."var tabs=['ScriptPanel','Script2Panel','FormPanel','EmailPanel','CustomerChatPanel','InternalChatPanel'],front=false;\n"
		."for(i=0;i<tabs.length;i++){var p=document.getElementById(tabs[i]),v=!!p&&p.parentNode==app&&p.style.visibility=='visible';sw(app,'agc-h-tab-'+tabs[i],v);if(v){front=true;}}\n"
		."sw(app,'agc-h-tab-MainPanel',!front);\n"
		."var f=app.querySelectorAll('.agc-field');for(i=0;i<f.length;i++){sw(f[i],'agc-h-empty',!f[i].querySelector('input:not([type=hidden]),select,textarea,a,span[id\$=DISP]'));}\n"
		."f=app.querySelector('.agc-form');sw(f,'agc-h-nonotes',!!f&&!f.querySelector('textarea#call_notes'));};\n"
		."if(document.addEventListener){document.addEventListener('DOMContentLoaded',mirror,false);}window.setInterval(mirror,300);}\n"
		."})();\n"
		."</script>\n";
	}
?>
