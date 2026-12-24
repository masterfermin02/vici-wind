<?php
# admin_find.php - finds campaigns, users, lists and in-groups by id or name, for the
# search box in the top bar of the admin (part of the Tailwind skin project).
#
# Based on user_status.php, Copyright (C) 2022  Matt Florell <vicidial@gmail.com>    LICENSE: AGPLv2
#
# It only reads. What it shows follows the listings of admin.php: the campaigns allowed to
# the user group, the user groups it may view, and users up to the level of the one who looks.
# A phone number is not searched here: the page links to the lead search with the number in it.
#

$startMS = microtime();

header ("Content-type: text/html; charset=utf-8");

$report_name='Admin Search';

$add_copy_disabled=0;

require("dbconnect_mysqli.php");
require("functions.php");

$PHP_AUTH_USER=$_SERVER['PHP_AUTH_USER'];
$PHP_AUTH_PW=$_SERVER['PHP_AUTH_PW'];
$PHP_SELF=$_SERVER['PHP_SELF'];
$PHP_SELF = preg_replace('/\.php.*/i','.php',$PHP_SELF);
$q='';
if (isset($_GET["q"]))					{$q=$_GET["q"];}
	elseif (isset($_POST["q"]))			{$q=$_POST["q"];}
if (!is_string($q)) {$q='';}
$q = trim(substr($q,0,200));
if (function_exists('mb_substr')) {$q = mb_substr($q,0,50,'UTF-8');} else {$q = substr($q,0,50);}
if (isset($_GET["DB"]))					{$DB=$_GET["DB"];}
	elseif (isset($_POST["DB"]))		{$DB=$_POST["DB"];}

$StarTtimE = date("U");
$TODAY = date("Y-m-d");
$NOW_TIME = date("Y-m-d H:i:s");
$ip = getenv("REMOTE_ADDR");
$check_time = ($StarTtimE - 86400);
$date = date("r");
$ip = getenv("REMOTE_ADDR");
$browser = getenv("HTTP_USER_AGENT");

$DB=preg_replace("/[^0-9a-zA-Z]/","",$DB);

#############################################
##### START SYSTEM_SETTINGS LOOKUP #####
$stmt = "SELECT use_non_latin,webroot_writable,outbound_autodial_active,user_territories_active,level_8_disable_add,enable_languages,language_method,allow_chats,admin_screen_colors,allow_web_debug FROM system_settings;";
$rslt=mysql_to_mysqli($stmt, $link);
#if ($DB) {echo "$stmt\n";}
$qm_conf_ct = mysqli_num_rows($rslt);
if ($qm_conf_ct > 0)
	{
	$row=mysqli_fetch_row($rslt);
	$non_latin =						$row[0];
	$webroot_writable =					$row[1];
	$SSoutbound_autodial_active =		$row[2];
	$user_territories_active =			$row[3];
	$SSlevel_8_disable_add =			$row[4];
	$SSenable_languages =				$row[5];
	$SSlanguage_method =				$row[6];
	$SSallow_chats =					$row[7];
	$SSadmin_screen_colors =			$row[8];
	$SSallow_web_debug =				$row[9];
	}
if ($SSallow_web_debug < 1) {$DB=0;}
##### END SETTINGS LOOKUP #####
###########################################


if ($non_latin < 1)
	{
	$PHP_AUTH_USER = preg_replace('/[^-_0-9a-zA-Z]/', '', $PHP_AUTH_USER);
	$PHP_AUTH_PW = preg_replace('/[^-_0-9a-zA-Z]/', '', $PHP_AUTH_PW);
	}
else
	{
	$PHP_AUTH_USER = preg_replace('/[^-_0-9\p{L}]/u', '', $PHP_AUTH_USER);
	$PHP_AUTH_PW = preg_replace('/[^-_0-9\p{L}]/u', '', $PHP_AUTH_PW);
	}


$SSmenu_background='015B91';
$SSframe_background='D9E6FE';
$SSstd_row1_background='9BB9FB';
$SSstd_row2_background='B9CBFD';
$SSstd_row3_background='8EBCFD';
$SSstd_row4_background='B6D3FC';
$SSstd_row5_background='A3C3D6';
$SSalt_row1_background='BDFFBD';
$SSalt_row2_background='99FF99';
$SSalt_row3_background='CCFFCC';

if ($SSadmin_screen_colors != 'default')
	{
	$stmt = "SELECT menu_background,frame_background,std_row1_background,std_row2_background,std_row3_background,std_row4_background,std_row5_background,alt_row1_background,alt_row2_background,alt_row3_background FROM vicidial_screen_colors where colors_id='$SSadmin_screen_colors';";
	$rslt=mysql_to_mysqli($stmt, $link);
	if ($DB) {echo "$stmt\n";}
	$colors_ct = mysqli_num_rows($rslt);
	if ($colors_ct > 0)
		{
		$row=mysqli_fetch_row($rslt);
		$SSmenu_background =		$row[0];
		$SSframe_background =		$row[1];
		$SSstd_row1_background =	$row[2];
		$SSstd_row2_background =	$row[3];
		$SSstd_row3_background =	$row[4];
		$SSstd_row4_background =	$row[5];
		$SSstd_row5_background =	$row[6];
		$SSalt_row1_background =	$row[7];
		$SSalt_row2_background =	$row[8];
		$SSalt_row3_background =	$row[9];
		}
	}
$Mhead_color =	$SSstd_row5_background;
$Mmain_bgcolor = $SSmenu_background;
$Mhead_color =	$SSstd_row5_background;


$stmt="SELECT selected_language from vicidial_users where user='$PHP_AUTH_USER';";
if ($DB) {echo "|$stmt|\n";}
$rslt=mysql_to_mysqli($stmt, $link);
$sl_ct = mysqli_num_rows($rslt);
if ($sl_ct > 0)
	{
	$row=mysqli_fetch_row($rslt);
	$VUselected_language =		$row[0];
	}

$auth=0;
$reports_auth=0;
$admin_auth=0;
$auth_message = user_authorization($PHP_AUTH_USER,$PHP_AUTH_PW,'REPORTS',1,0);
if ($auth_message == 'GOOD')
	{$auth=1;}

if ($auth > 0)
	{
	$stmt="SELECT count(*) from vicidial_users where user='$PHP_AUTH_USER' and user_level > 7;";
	if ($DB) {echo "|$stmt|\n";}
	$rslt=mysql_to_mysqli($stmt, $link);
	$row=mysqli_fetch_row($rslt);
	$admin_auth=$row[0];
	if ($admin_auth < 1)
		{
		echo _QXZ("You do not have permission to be here").": |$PHP_AUTH_USER|\n";
		exit;
		}
	}
else
	{
	$VDdisplayMESSAGE = _QXZ("Login incorrect, please try again");
	if ($auth_message == 'LOCK')
		{
		$VDdisplayMESSAGE = ("Too many login attempts, try again in 15 minutes");
		Header ("Content-type: text/html; charset=utf-8");
		echo "$VDdisplayMESSAGE: |$PHP_AUTH_USER|$auth_message|\n";
		exit;
		}
	if ($auth_message == 'IPBLOCK')
		{
		$VDdisplayMESSAGE = _QXZ("Your IP Address is not allowed") . ": $ip";
		Header ("Content-type: text/html; charset=utf-8");
		echo "$VDdisplayMESSAGE: |$PHP_AUTH_USER|$auth_message|\n";
		exit;
		}
	Header("WWW-Authenticate: Basic realm=\"CONTACT-CENTER-ADMIN\"");
	Header("HTTP/1.0 401 Unauthorized");
	echo "$VDdisplayMESSAGE: |$PHP_AUTH_USER|$auth_message|\n";
	exit;
	}


$stmt="SELECT user_level from vicidial_users where user='$PHP_AUTH_USER';";
$rslt=mysql_to_mysqli($stmt, $link);
$row=mysqli_fetch_row($rslt);
$LOGuser_level				=$row[0];

if (($LOGuser_level < 9) and ($SSlevel_8_disable_add > 0))
	{$add_copy_disabled++;}


##### BEGIN log visit to the vicidial_report_log table #####
$LOGip = getenv("REMOTE_ADDR");
$LOGbrowser = getenv("HTTP_USER_AGENT");
$LOGscript_name = getenv("SCRIPT_NAME");
$LOGserver_name = getenv("SERVER_NAME");
$LOGserver_port = getenv("SERVER_PORT");
$LOGrequest_uri = getenv("REQUEST_URI");
$LOGhttp_referer = getenv("HTTP_REFERER");
$LOGbrowser=preg_replace("/\'|\"|\\\\/","",$LOGbrowser);
$LOGrequest_uri=preg_replace("/\'|\"|\\\\/","",$LOGrequest_uri);
$LOGhttp_referer=preg_replace("/\'|\"|\\\\/","",$LOGhttp_referer);
if (preg_match("/443/i",$LOGserver_port)) {$HTTPprotocol = 'https://';}
  else {$HTTPprotocol = 'http://';}
if (($LOGserver_port == '80') or ($LOGserver_port == '443') ) {$LOGserver_port='';}
else {$LOGserver_port = ":$LOGserver_port";}
$LOGfull_url = "$HTTPprotocol$LOGserver_name$LOGserver_port$LOGrequest_uri";

$LOGhostname = php_uname('n');
if (strlen($LOGhostname)<1) {$LOGhostname='X';}
if (strlen($LOGserver_name)<1) {$LOGserver_name='X';}

$stmt="SELECT webserver_id FROM vicidial_webservers where webserver='$LOGserver_name' and hostname='$LOGhostname' LIMIT 1;";
$rslt=mysql_to_mysqli($stmt, $link);
if ($DB) {echo "$stmt\n";}
$webserver_id_ct = mysqli_num_rows($rslt);
if ($webserver_id_ct > 0)
	{
	$row=mysqli_fetch_row($rslt);
	$webserver_id = $row[0];
	}
else
	{
	##### insert webserver entry
	$stmt="INSERT INTO vicidial_webservers (webserver,hostname) values('$LOGserver_name','$LOGhostname');";
	if ($DB) {echo "$stmt\n";}
	$rslt=mysql_to_mysqli($stmt, $link);
	$affected_rows = mysqli_affected_rows($link);
	$webserver_id = mysqli_insert_id($link);
	}

$stmt="INSERT INTO vicidial_report_log set event_date=NOW(), user='$PHP_AUTH_USER', ip_address='$LOGip', report_name='$report_name', browser='$LOGbrowser', referer='$LOGhttp_referer', notes='$LOGserver_name:$LOGserver_port $LOGscript_name |$user, $stage, $group|', url='$LOGfull_url', webserver='$webserver_id';";
if ($DB) {echo "|$stmt|\n";}
$rslt=mysql_to_mysqli($stmt, $link);
$report_log_id = mysqli_insert_id($link);
##### END log visit to the vicidial_report_log table #####

$stmt="SELECT user_group,modify_users,modify_campaigns,modify_lists,modify_ingroups,modify_leads,modify_same_user_level from vicidial_users where user='$PHP_AUTH_USER';";
$rslt=mysql_to_mysqli($stmt, $link);
$row=mysqli_fetch_row($rslt);
$LOGuser_group =		$row[0];
$LOGmodify_users =		$row[1];
$LOGmodify_campaigns =	$row[2];
$LOGmodify_lists =		$row[3];
$LOGmodify_ingroups =	$row[4];
$LOGmodify_leads =		$row[5];

$stmt="SELECT allowed_campaigns,admin_viewable_groups from vicidial_user_groups where user_group='".mysqli_real_escape_string($link, $LOGuser_group)."';";
$rslt=mysql_to_mysqli($stmt, $link);
$row=mysqli_fetch_row($rslt);
$LOGallowed_campaigns =		$row[0];
$LOGadmin_viewable_groups =	$row[1];

# the same two limits as admin.php
$LOGallowed_campaignsSQL='';
if (!preg_match('/\-ALL/i', $LOGallowed_campaigns))
	{
	$rawLOGallowed_campaignsSQL = preg_replace("/ -/",'',$LOGallowed_campaigns);
	$rawLOGallowed_campaignsSQL = preg_replace("/ /","','",$rawLOGallowed_campaignsSQL);
	$LOGallowed_campaignsSQL = "and campaign_id IN('$rawLOGallowed_campaignsSQL')";
	}
$LOGadmin_viewable_groupsSQL='';
if ( (!preg_match('/\-\-ALL\-\-/i',$LOGadmin_viewable_groups)) and (strlen($LOGadmin_viewable_groups) > 3) )
	{
	$rawLOGadmin_viewable_groupsSQL = preg_replace("/ -/",'',$LOGadmin_viewable_groups);
	$rawLOGadmin_viewable_groupsSQL = preg_replace("/ /","','",$rawLOGadmin_viewable_groupsSQL);
	$LOGadmin_viewable_groupsSQL = "and user_group IN('---ALL---','$rawLOGadmin_viewable_groupsSQL')";
	}

$max_rows=25;
$found=array();
if (strlen($q) > 0)
	{
	# % and _ are looked for as they are, not as wildcards
	$q_like = mysqli_real_escape_string($link, addcslashes($q, '\\%_'));
	$q_id = mysqli_real_escape_string($link, $q);
	$queries = array();
	if ($LOGmodify_campaigns > 0)
		{$queries[] = array(_QXZ("Campaigns"), 'ADD=31&campaign_id=', "SELECT campaign_id,campaign_name,active from vicidial_campaigns where (campaign_id LIKE '%$q_like%' or campaign_name LIKE '%$q_like%') $LOGallowed_campaignsSQL order by (campaign_id='$q_id') desc,active desc,campaign_id limit ".($max_rows + 1).";");}
	if ($LOGmodify_users > 0)
		{$queries[] = array(_QXZ("Users"), 'ADD=3&user=', "SELECT user,full_name,active from vicidial_users where (user LIKE '%$q_like%' or full_name LIKE '%$q_like%') and user_level <= '$LOGuser_level' and user NOT IN('VDAD','VDCL') $LOGadmin_viewable_groupsSQL order by (user='$q_id') desc,active desc,full_name limit ".($max_rows + 1).";");}
	if ($LOGmodify_lists > 0)
		{$queries[] = array(_QXZ("Lists"), 'ADD=311&list_id=', "SELECT list_id,list_name,active from vicidial_lists where (list_id LIKE '%$q_like%' or list_name LIKE '%$q_like%') $LOGallowed_campaignsSQL order by (list_id='$q_id') desc,active desc,list_id limit ".($max_rows + 1).";");}
	if ($LOGmodify_ingroups > 0)
		{$queries[] = array(_QXZ("In-Groups"), 'ADD=3111&group_id=', "SELECT group_id,group_name,active from vicidial_inbound_groups where (group_id LIKE '%$q_like%' or group_name LIKE '%$q_like%') $LOGadmin_viewable_groupsSQL order by (group_id='$q_id') desc,active desc,group_id limit ".($max_rows + 1).";");}
	foreach ($queries as $query)
		{
		if ($DB) {echo "|$query[2]|\n";}
		$rslt=mysql_to_mysqli($query[2], $link);
		$rows=array();
		while ($rslt and ($row=mysqli_fetch_row($rslt))) {$rows[]=$row;}
		if (count($rows) > 0) {$found[] = array($query[0], $query[1], $rows);}
		}
	}
$q_phone = preg_replace('/[^0-9]/','',$q);
if ( (strlen($q_phone) < 6) or (preg_match('/[A-Za-z]/',$q)) ) {$q_phone='';}

?>
<html>
<head>
<META HTTP-EQUIV="Content-Type" CONTENT="text/html; charset=utf-8">
<title><?php echo _QXZ("ADMINISTRATION").": "._QXZ("Search"); ?></title>
<?php

##### BEGIN Set variables to make header show properly #####
$ADD =					'';
$hh =					'';
$sh =					'';
$LOGast_admin_access =	'1';
$ADMIN =				'admin.php';
$header_selected_bold='<b>';
$header_nonselected_bold='';
$subcamp_color =	'#C6C6C6';
$adm_page_name =	_QXZ("Search");
$adm_find_q =		$q;
##### END Set variables to make header show properly #####

require("admin_header.php");

echo "<div class=\"adm-found\">\n";
if (strlen($q) < 1)
	{echo "<p>"._QXZ("Type an id, a name or a phone number in the box above.")."</p>\n";}
if ( (strlen($q_phone) > 0) and ($LOGmodify_leads > 0) )
	{echo "<p><a class=\"adm-found-lead\" href=\"admin_search_lead.php?phone=$q_phone\">"._QXZ("Search the leads with the phone number")." $q_phone</a></p>\n";}
if ( (strlen($q) > 0) and (count($found) < 1) )
	{echo "<p>"._QXZ("No campaign, user, list or in-group matches").": <b>".htmlspecialchars($q, ENT_QUOTES, 'UTF-8')."</b></p>\n";}
foreach ($found as $group)
	{
	echo "<section class=\"adm-found-group\"><h2>$group[0]</h2>\n<ul>\n";
	foreach (array_slice($group[2],0,$max_rows) as $row)
		{
		echo "<li><a href=\"admin.php?$group[1]".htmlspecialchars(urlencode($row[0]), ENT_QUOTES, 'UTF-8')."\"><b>".htmlspecialchars($row[0], ENT_QUOTES, 'UTF-8')."</b> <span>".htmlspecialchars($row[1], ENT_QUOTES, 'UTF-8')."</span>";
		if ($row[2] != 'Y') {echo " <i>"._QXZ("inactive")."</i>";}
		echo "</a></li>\n";
		}
	echo "</ul>\n";
	if (count($group[2]) > $max_rows) {echo "<p class=\"adm-found-more\">"._QXZ("Only the first results are shown").": $max_rows</p>\n";}
	echo "</section>\n";
	}
echo "</div>\n";

$endMS = microtime();
$startMSary = explode(" ",$startMS);
$endMSary = explode(" ",$endMS);
$TOTALrun = (($endMSary[0] - $startMSary[0]) + ($endMSary[1] - $startMSary[1]));
$stmt="UPDATE vicidial_report_log set run_time='$TOTALrun' where report_log_id='$report_log_id';";
$rslt=mysql_to_mysqli($stmt, $link);

?>
</main>
</div>
</div>
</body>
</html>
