<?php
    // 2026-10-21 (community plan F4): live figures for the welcome text, cached for
    // 12 hours in the system temp dir (the two COUNT queries take about 0.7 s).
    function ss_competition_figures()
    {
        global $mysqli, $events;
        $year = (int) get_current_year();
        $week = (int) get_current_week();
        $cache = sys_get_temp_dir() . '/ss-comp-welcome-figures-v2.json';
        $data = null;
        if (is_file($cache) && filemtime($cache) > time() - 12 * 3600) {
            $data = json_decode((string) @file_get_contents($cache), true);
        }
        if (!is_array($data) || empty($data['raw_year']) || $data['raw_year'] != $year || ($data['raw_week'] ?? 0) != $week) {
            $data = array('raw_year' => $year, 'raw_week' => $week, 'year_competitors' => 0, 'week_competitors' => 0, 'results' => 0, 'all_competitors' => 0);
            $q = $mysqli->query("SELECT COUNT(DISTINCT userId) AS c FROM weeklyResults WHERE yearId = $year");
            if ($q && ($row = $q->fetch_assoc())) {
                $data['year_competitors'] = (int) $row['c'];
            }
            // the most recent completed week (the week in progress would drag the figure down)
            $prev = $year - 1;
            $q = $mysqli->query("SELECT COUNT(DISTINCT userId) AS c FROM weeklyResults WHERE (yearId = $year AND weekId < $week) OR yearId = $prev GROUP BY yearId, weekId ORDER BY yearId DESC, weekId DESC LIMIT 1");
            if ($q && ($row = $q->fetch_assoc())) {
                $data['week_competitors'] = (int) $row['c'];
            }
            $q = $mysqli->query("SELECT COUNT(*) AS c, COUNT(DISTINCT userId) AS u FROM weeklyResults");
            if ($q && ($row = $q->fetch_assoc())) {
                $data['results'] = (int) $row['c'];
                $data['all_competitors'] = (int) $row['u'];
            }
            @file_put_contents($cache, json_encode($data), LOCK_EX);
        }
        $round = function ($n, $to) { return number_format(floor($n / $to) * $to); };
        return array(
            'year' => $year,
            'events' => is_countable($events) ? count($events) : 39,
            'year_competitors' => number_format((int) $data['year_competitors']),
            'week_competitors' => $data['week_competitors'] ? $round($data['week_competitors'], 10) : 'two hundred',
            'results' => $round($data['results'], 1000),
            'all_competitors' => $round($data['all_competitors'], 100),
        );
    }

    // 2026-12-06: read-only cached snapshot for the guest landing page (15-min cache).
    // Does not alter any competition logic or logged-in behaviour.
    function ss_competition_guest_preview()
    {
        global $mysqli, $events;
        $year = (int) get_current_year();
        $week = (int) get_current_week();
        $cache = sys_get_temp_dir() . '/ss-comp-guest-preview-v2.json';
        $data = null;
        if (is_file($cache) && filemtime($cache) > time() - 900) {
            $data = json_decode((string) @file_get_contents($cache), true);
        }
        if (!is_array($data) || ($data['cur_year'] ?? 0) != $year || ($data['cur_week'] ?? 0) != $week) {
            $data = array(
                'cur_year' => $year,
                'cur_week' => $week,
                'cur_name' => get_competition_name($week, $year),
                'cur_entrants' => 0,
                'sample_name' => get_competition_name($week, $year),
                'is_prev_week' => false,
                'top3' => array(),
                'count_333' => 0,
                'median_333' => '',
                'slowest_333' => '',
                'top_events' => array(),
            );
            $q = $mysqli->query("SELECT COUNT(DISTINCT userId) AS c FROM weeklyResults WHERE yearId = $year AND weekId = $week");
            if ($q && ($row = $q->fetch_assoc())) {
                $data['cur_entrants'] = (int) $row['c'];
            }

            // Pick current week for 3x3 preview if at least 5 completed averages exist; otherwise show previous week.
            // Note: weeklyResults.average and weeklyResults.best are stored in centiseconds (seconds * 100).
            $sy = $year;
            $sw = $week;
            $q3 = $mysqli->query("SELECT userId, average, best FROM weeklyResults WHERE yearId = $sy AND weekId = $sw AND eventId = 2 AND average > 0 AND average < 888800 ORDER BY average ASC, best ASC");
            $rows3 = array();
            if ($q3) {
                while ($r = $q3->fetch_assoc()) {
                    $rows3[] = $r;
                }
            }
            if (count($rows3) < 5 && function_exists('get_previous_week') && function_exists('get_previous_week_year')) {
                $sy = (int) get_previous_week_year();
                $sw = (int) get_previous_week();
                $data['sample_name'] = get_competition_name($sw, $sy);
                $data['is_prev_week'] = true;
                $rows3 = array();
                $q3 = $mysqli->query("SELECT userId, average, best FROM weeklyResults WHERE yearId = $sy AND weekId = $sw AND eventId = 2 AND average > 0 AND average < 888800 ORDER BY average ASC, best ASC");
                if ($q3) {
                    while ($r = $q3->fetch_assoc()) {
                        $rows3[] = $r;
                    }
                }
            }

            $fmtCs = function ($cs) {
                $sec = ((float) $cs) / 100.0;
                return function_exists('prettyNumber') ? prettyNumber($sec) : number_format($sec, 2, '.', '');
            };
            $n = count($rows3);
            $data['count_333'] = $n;
            if ($n > 0) {
                foreach (array_slice($rows3, 0, 3) as $r) {
                    $pInfo = function_exists('get_person_info') ? get_person_info((int) $r['userId']) : null;
                    $dName = ($pInfo && !empty($pInfo['displayName'])) ? $pInfo['displayName'] : ('Competitor #' . (int) $r['userId']);
                    $data['top3'][] = array(
                        'name' => $dName,
                        'avg' => $fmtCs($r['average']),
                        'best' => (isset($r['best']) && $r['best'] > 0 && $r['best'] < 888800) ? $fmtCs($r['best']) : '',
                    );
                }
                $mid = $rows3[(int) floor($n / 2)]['average'];
                $last = $rows3[$n - 1]['average'];
                $data['median_333'] = $fmtCs($mid);
                $data['slowest_333'] = $fmtCs($last);
            }

            $qe = $mysqli->query("SELECT eventId, COUNT(DISTINCT userId) AS c FROM weeklyResults WHERE yearId = $sy AND weekId = $sw GROUP BY eventId ORDER BY c DESC LIMIT 8");
            if ($qe) {
                while ($r = $qe->fetch_assoc()) {
                    $eid = (int) $r['eventId'];
                    $ename = (is_object($events) && method_exists($events, 'name')) ? $events->name($eid) : (function_exists('get_short_event_name') ? get_short_event_name($eid) : ('Event ' . $eid));
                    $data['top_events'][] = array('id' => $eid, 'name' => $ename, 'count' => (int) $r['c']);
                }
            }
            @file_put_contents($cache, json_encode($data), LOCK_EX);
        }
        return $data;
    }
?>
<div class="centerText">
<?php
    if(!$currentUserId) {
        if ($sessionType == "old") {
            echo <<<END
            <h2 class="centerText">Log on:</h2><br>
            <form action='index.php' method='post' onsubmit='return checkSettings(event);'><br>
                <input id='brugernavn' class='input-cp' type='text' name='brugernavn' autofocus onClick = '{this.value = "";}' /><br>
                <input id='password' class='input-cp' type='password' name='password' onClick = '{this.value = "";}' /><br>
                <input type='hidden' value='logIn.php' name='update' />
                <input type='hidden' value='false' name='defaultManualEntry' />
                <div class="centerText"><input type='submit' class='button button--primary' value='Login!' id='submitButton'/></div>
            </form>
END;
        } else {
            // 2026-12-06: enriched read-only guest landing view (live figures, 3x3 preview, events, countdown).
            // Strictly guest-only markup; competition functionality and logged-in views remain untouched.
            $f = ss_competition_figures();
            $p = ss_competition_guest_preview();
            $login = '/login/?_xfRedirect=' . rawurlencode('/competition/index.php?side=weeklySubmit');
            $remSec = function_exists('get_time_to_next_week') ? max(0, (int) get_time_to_next_week()) : 0;
            $remDays = (int) floor($remSec / 86400);
            $remHours = (int) floor(($remSec % 86400) / 3600);
            $remLabel = $remDays > 0 ? "{$remDays}d {$remHours}h left" : "{$remHours}h left";
            $curEntrantsText = $p['cur_entrants'] > 0 ? (number_format($p['cur_entrants']) . ' entered so far') : 'New week just opened';
            $curNameEsc = htmlspecialchars($p['cur_name'], ENT_QUOTES, 'UTF-8');
            $sampleNameEsc = htmlspecialchars($p['sample_name'], ENT_QUOTES, 'UTF-8');
            $sampleHeading = $p['is_prev_week'] ? "Last week's 3x3x3 highlights ({$sampleNameEsc})" : "This week's 3x3x3 leaders ({$sampleNameEsc})";

            $topRowsHtml = '';
            foreach ($p['top3'] as $idx => $row) {
                $rank = $idx + 1;
                $nameEsc = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
                $avgEsc = htmlspecialchars($row['avg'], ENT_QUOTES, 'UTF-8');
                $bestEsc = $row['best'] !== '' ? (' <span class="ss-cg-best">(best ' . htmlspecialchars($row['best'], ENT_QUOTES, 'UTF-8') . ')</span>') : '';
                $topRowsHtml .= "<tr><td class=\"ss-cg-rank\">#{$rank}</td><td class=\"ss-cg-who\">{$nameEsc}</td><td class=\"ss-cg-time\"><b>{$avgEsc}</b>{$bestEsc}</td></tr>";
            }

            $eventsHtml = '';
            foreach ($p['top_events'] as $ev) {
                $evName = htmlspecialchars($ev['name'], ENT_QUOTES, 'UTF-8');
                $evCount = (int) $ev['count'];
                $evId = (int) $ev['id'];
                $eventsHtml .= "<a class=\"ss-cg-pill\" href=\"/competition/showWeeks.php?selectEvent={$evId}\">{$evName} <span>{$evCount}</span></a>";
            }

            $medianHtml = '';
            if ($p['count_333'] > 0 && $p['median_333'] !== '') {
                $medEsc = htmlspecialchars($p['median_333'], ENT_QUOTES, 'UTF-8') . (strpos($p['median_333'], ':') === false ? 's' : '');
                $slowEsc = htmlspecialchars($p['slowest_333'], ENT_QUOTES, 'UTF-8') . (strpos($p['slowest_333'], ':') === false ? 's' : '');
                $medianHtml = "<div class=\"ss-cg-range\"><span><b>{$p['count_333']}</b> 3x3x3 averages</span> &middot; <span>Median: <b>{$medEsc}</b></span> &middot; <span>Times up to <b>{$slowEsc}</b></span></div>";
            }

            echo <<<END
            <style>
                .ss-comp-guest { max-width: 820px; margin: 12px auto 24px; text-align: left; }
                .ss-comp-guest .ss-cg-badge { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; padding: 4px 12px; border-radius: 999px; background: rgba(41, 93, 149, .12); color: #295d95; margin-bottom: 10px; }
                .ss-comp-guest h1 { margin: 0 0 10px; font-size: 28px; line-height: 1.2; }
                .ss-comp-guest .ss-cg-lead { font-size: 15px; line-height: 1.6; margin: 0 0 18px; }
                .ss-comp-guest .ss-comp-cta { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 10px; }
                .ss-comp-guest .ss-comp-hint { font-size: 13px; opacity: .82; margin: 0 0 22px; }
                .ss-comp-guest .ss-cg-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 16px; margin-top: 18px; }
                .ss-comp-guest .ss-cg-card { border: 1px solid rgba(127, 127, 127, .24); border-radius: 10px; padding: 16px 18px; background: rgba(127, 127, 127, .05); }
                .ss-comp-guest .ss-cg-card h2 { margin: 0 0 10px; font-size: 16px; font-weight: 700; }
                .ss-comp-guest .ss-cg-table { width: 100%; border-collapse: collapse; font-size: 14px; }
                .ss-comp-guest .ss-cg-table td { padding: 6px 4px; border-top: 1px solid rgba(127, 127, 127, .16); }
                .ss-comp-guest .ss-cg-table tr:first-child td { border-top: none; }
                .ss-comp-guest .ss-cg-rank { width: 32px; font-weight: 700; opacity: .75; }
                .ss-comp-guest .ss-cg-time { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
                .ss-comp-guest .ss-cg-best { font-size: 12px; opacity: .75; font-weight: 400; }
                .ss-comp-guest .ss-cg-range { margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(127, 127, 127, .18); font-size: 13px; opacity: .88; }
                .ss-comp-guest .ss-cg-pills { display: flex; flex-wrap: wrap; gap: 8px; }
                .ss-comp-guest .ss-cg-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 999px; font-size: 13px; border: 1px solid rgba(127, 127, 127, .26); text-decoration: none; }
                .ss-comp-guest .ss-cg-pill span { font-size: 11px; opacity: .72; font-variant-numeric: tabular-nums; }
                .ss-comp-guest .ss-cg-links { margin-top: 12px; font-size: 13px; display: flex; flex-wrap: wrap; gap: 14px; }
                @media (max-width: 720px) { .ss-comp-guest .ss-cg-grid { grid-template-columns: 1fr; } }
                html[data-variation="alternate"] .ss-comp-guest .ss-cg-badge { background: rgba(156, 195, 234, .16); color: #9cc3ea; }
            </style>
            <div class="ss-comp-welcome ss-comp-guest">
                <div class="ss-cg-badge">Week {$curNameEsc} &middot; {$remLabel} &middot; {$curEntrantsText}</div>
                <h1>Weekly Competition</h1>
                <p class="ss-cg-lead">Every week since 2007, cubers from all over the world post their times here in {$f['events']} events, from 3x3 to multi-blind.
                <b>{$f['year_competitors']} members</b> have competed in {$f['year']} so far, about {$f['week_competitors']} each week, and the archive holds <b>{$f['results']} results</b> from {$f['all_competitors']} competitors.
                Any time counts: beginners and record holders compete in the same ranking.</p>
                <p class="ss-comp-cta">
                    <a class="button button--primary" href="$login">Log in to enter this week</a>
                    <a class="button" href="/register/">Register free</a>
                    <a class="button" href="/pages/timer/">Try the free Timer</a>
                    <a class="button" href="/pages/how-to-compete/">How it works</a>
                </p>
                <p class="ss-comp-hint">Free account &mdash; submit 5 solves in any event, track your personal records, and climb the weekly rankings.</p>
                <div class="ss-cg-grid">
                    <div class="ss-cg-card">
                        <h2>{$sampleHeading}</h2>
                        <table class="ss-cg-table"><tbody>{$topRowsHtml}</tbody></table>
                        {$medianHtml}
                        <div class="ss-cg-links">
                            <a href="/competition/showWeeks.php">Browse full weekly results &rarr;</a>
                            <a href="/competition/showRecords.php">Competition records &rarr;</a>
                        </div>
                    </div>
                    <div class="ss-cg-card">
                        <h2>Popular events ({$f['events']} total)</h2>
                        <div class="ss-cg-pills">{$eventsHtml}</div>
                        <div class="ss-cg-links">
                            <a href="/competition/showEvents.php">All event rankings &rarr;</a>
                            <a href="/pages/how-to-compete/">Rules &amp; formats &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
END;
        }
    } else {
        $personInfo = get_person_info($currentUserId);
        $username = $personInfo['username'];
        $firstName = $personInfo['firstName'];
        $lastName = $personInfo['lastName'];
        $displayName = $personInfo['displayName'];
        $email = $personInfo['email'];
        $hideNamesChecked = ($personInfo['hideNames'] == 1) ? 'checked' : '';
        
        if ($sessionType == "old") {
        echo <<<END
        <h1><u> Profile </u></h1><br>
        <form action='index.php' method='post' onsubmit='return validate(event);'>
            <div class='centerText'>
                <table align='center'>
                    <tbody>
                        <tr>
                            <th class='r'>Username:</th>
                            <th class='l' id='username'>$username</th>
                            <th></th>
                        </tr>
                        <tr>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                        </tr>
                        <tr>
                            <th>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Old Password:</th>
                            <th><input type="password" name="oldPassword" onChange='enableChanges(event);' onkeydown='handlePasswordKeydown(event);' autofocus /></th>
                        </tr>
                    </tbody>
                </table>
                <div>For security reasons, you must verify your existing password before changing your profile data.</div>
                <table align='center'>
                    <tbody>
                        <tr>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                        </tr>
                        <tr>
                            <th class='r'>email address:</th>
                            <th class='l'><input class='enableWithPassword' disabled id='email' name='email' value='$email' /></th>
                        </tr>
                        <tr>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                        </tr>
                        <tr>
                            <th class='r'>New Password:</th>
                            <th class='l'><input class='enableWithPassword' disabled type="password" name="newPassword" id='password' /></th>
                        </tr>
                        <tr>
                            <th class='r'>Retype New Password:</th>
                            <th class='l'><input class='enableWithPassword' disabled type="password" name="password2" id="password2" /></th>
                        </tr>
                        <tr>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                        </tr>
                        <tr>
                            <th class='r'>First Name:</th>
                            <th class='l'><input class='enableWithPassword' disabled id='firstName' name='firstName' value='$firstName' onChange='name_changed()' /></th>
                        </tr>
                        <tr>
                            <th class='r'>Last Name:</th>
                            <th class='l'><input class='enableWithPassword' disabled id='lastName' name='lastName' value='$lastName'  onChange='name_changed()' /></th>
                        </tr>
                        <tr>
                            <th class='r'>Name displayed to others:</th>
                            <th class='l' id='displayName'>$displayName</th>
                        </tr>
                        <tr>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                        </tr>
                    </tbody>
                </table>
                <input class='enableWithPassword' disabled type='checkbox' id='hideNames' name='hideNames' $hideNamesChecked onChange='name_changed()' />
                <label for='hideNames'>Display username instead of first and last names</label>
            </div><br><br>
            <input type="hidden" value="changeProfile.php" name="update" />
            <input class='button button--primary enableWithPassword' disabled type='submit' value='Save Changes' />
        </form>
END;
        } else {
        echo <<<END
        <h1><u> Profile </u></h1><br>
        <form action='index.php' method='post' onsubmit='return validate(event);'>
            <div class='centerText'>
                <table align='center'>
                    <tbody>
                        <tr>
                            <th class='r'>Username:</th>
                            <th class='l' id='username'>$username</th>
                            <th></th>
                        </tr>
                    </tbody>
                </table>
                <table align='center'>
                    <tbody>
                        <tr>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                        </tr>
                        <tr>
                            <th class='r'>First Name:</th>
                            <th class='l'><input id='firstName' name='firstName' value='$firstName' onChange='name_changed()' /></th>
                        </tr>
                        <tr>
                            <th class='r'>Last Name:</th>
                            <th class='l'><input id='lastName' name='lastName' value='$lastName'  onChange='name_changed()' /></th>
                        </tr>
                        <tr>
                            <th class='r'>Name displayed to others:</th>
                            <th class='l' id='displayName'>$displayName</th>
                        </tr>
                        <tr>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                            <th>&nbsp;</th>
                        </tr>
                    </tbody>
                </table>
                <input type='checkbox' id='hideNames' name='hideNames' $hideNamesChecked onChange='name_changed()' />
                <label for='hideNames'>Display username instead of first and last names</label>
            </div><br><br>
            <input type="hidden" value="changeProfile.php" name="update" />
            <input type='submit' class='button button--primary' value='Save Changes' />
        </form>
END;
        }
    }

    if ($currentUserId) {
        // 2026-10-21 (community plan F4): live figures instead of the 2013 copy
        // ("aired on 4th January 2012", "5400 users", "370,000 results").
        $f = ss_competition_figures();
        echo <<<END
        <div class="ss-comp-welcome">
            <h2>Welcome!</h2>
            <p>Every week since 2007, cubers from all over the world post their times here in {$f['events']} events.
            <b>{$f['year_competitors']} members</b> have competed in {$f['year']} so far, about {$f['week_competitors']} each week, and the archive holds <b>{$f['results']} results</b> from {$f['all_competitors']} competitors.
            Any time counts: beginners and record holders compete in the same ranking.</p>
            <p class="ss-comp-cta">
                <a class="button button--primary" href="/competition/index.php?side=weeklySubmit">Enter this week's competition</a>
                <a class="button" href="/pages/how-to-compete/">How it works</a>
            </p>
        </div>
END;
    }
    echo "</div>";
?>
<script>
    var changesEnabled = false;

    function name_changed()
    {
        if (document.getElementById('hideNames').checked) {
            document.getElementById('displayName').innerHTML = document.getElementById('username').innerHTML;
        } else {
            document.getElementById('displayName').innerHTML = document.getElementById('firstName').value + " " + document.getElementById('lastName').value;
        }
    }

    function checkSettings(event)
    {
        if (localStorage.getItem('defaultManualEntry') === 'true') {
            document.getElementsByName('defaultManualEntry')[0].value = 'true';
        }
    }

    function validate(event)
    {
        if (localStorage.getItem('defaultManualEntry') === 'true') {
            document.getElementsByName('defaultManualEntry')[0].value = 'true';
        }
        if (document.getElementById('password').value !== document.getElementById('password2').value) {
            event.preventDefault();
            alert("New passwords must match");
            return false;
        }
        return true;
    }

    function enableChanges(event)
    {
        if (!changesEnabled) {
            changesEnabled = true;
            var inputs = document.getElementsByClassName('enableWithPassword');
            for (i = 0; i < inputs.length; ++i) {
                inputs[i].disabled = false;
            }
        }
    }
    
    function handlePasswordKeydown(event)
    {
        if (event.keyCode === 13 || (event.keyCode === 9 && !changesEnabled)) {
            enableChanges();
            event.preventDefault();
        }
    }
</script>