<?php
    $title = "Weekly Competition Records (speedsolving.com)";

    print <<<EOD
    <style>
        .eventLink a {
            color: black;
        }
        .eventLink a:hover {
            color: #c63a00;
            text-decoration: none;
            text-shadow: none;
        }
     
        td.C, th.C {
            text-align: center;
            font-weight: bold;
        }
   
        td.F, th.F {
            width: 90%;
            font-weight: bold;
        }
        .table-striped>tbody>tr:nth-of-type(odd) {
            background-color:white;
        }
        .table-striped>tbody>tr:nth-of-type(even) {
            background-color:#e9e9e9;
        }
        .chosen-button {
            color: #fff;
            font-family: Arial, Helvetica, sans-serif;
            text-align: center;
            vertical-align: middle;
            font-weight: normal;
            width: auto;
            border: 1px solid #000;
            padding: 6px 12px;
            margin: 0;
            line-height: 3;
            height: 34px;
            font-size: 1em;
            background: #294772;
            border-radius: 0px;
        }

        .unchosen-button {
            color: #fff;
            font-family: Arial, Helvetica, sans-serif;
            text-align: center;
            vertical-align: middle;
            font-weight: normal;
            width: auto;
            border: 1px solid #000;
            padding: 6px 12px;
            margin: 0;
            line-height: 3;
            height: 34px;
            font-size: 1em;
            background: #375e97;
            border-radius: 0px;
        }
        .chosen-all-button {
            color: #fff;
            font-family: Arial, Helvetica, sans-serif;
            text-align: center;
            vertical-align: middle;
            font-weight: normal;
            width: auto;
            border: 1px solid #000;
            padding: 0px 4px;
            margin: 0;
            line-height: 3;
            height: 34px;
            font-size: 1em;
            background: #375e97;
            border-radius: 4px;
        }
        .unchosen-all-button {
            color: #fff;
            font-family: Arial, Helvetica, sans-serif;
            text-align: center;
            vertical-align: middle;
            font-weight: normal;
            width: auto;
            border: 1px solid #000;
            padding: 0px 4px;
            margin: 0;
            line-height: 3;
            height: 34px;
            font-size: 1em;
            background: #e64503;
            border-radius: 4px;
        }
        .tooltip .eventTooltiptext {
            width: auto;
            bottom: 100%;
            left: 0;
            margin-left: -50%;
            padding: 0px 4px;
        }
        .tooltip .eventTooltiptext::after {
            content: " ";
            position: absolute;
            top: 100%; /* At the bottom of the tooltip */
            left: 50%;
            margin-left: 0px;
            border-width: 5px;
            border-style: solid;
            border-color: black transparent transparent transparent;
        }
        .event-item a {
            color: #e64503;
        }
        .event-item a:hover {
            text-shadow: none;
            color: gray;
        }
        .form-group {
            color: black;
        }
        .title-text {
            text-align: left;
            font-size: large;
            color: black;
        }
        .dropdown {
            position: relative;
        }
        .dropdown-content {
            display: none;
            position: absolute;
            top: 29px;
            left: 0;
            line-height: 2;
            color: gray;
            background-color: white;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            padding: 0px 4px;
            z-index: 1;
        }
        .dropdown:hover .dropdown-content {
            display: block;
        }
        .dropdown-content a {
            color: gray;
        }
    </style>
EOD;
    $eventSelected = filter_input(INPUT_GET, 'eventId', FILTER_VALIDATE_INT);
    if (!$eventSelected) {
        $eventSelected = "All";
    }
    $options = array("options" => array("regexp" => "/[a-zA-Z]*/"));
    $yearsSelected = filter_input(INPUT_GET, 'years', FILTER_VALIDATE_REGEXP, $options);
    $yearFilter = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
    if ($yearsSelected === "All") {
        $yearFilter = "";
    }
    $show = filter_input(INPUT_GET, 'show', FILTER_VALIDATE_REGEXP, $options);
    if (!isset($show)) {
        $show = "Mixed";
    }
    
    print <<<EOD
    <div id='canvasCondensed' style='color:black;background-color:white;padding:10px'>
EOD;

    echo "<h1 style='margin:0'>Weekly Competition Site Records<br>&nbsp;</h1>";
    
    // Event buttons
    print <<<EOD
        <div class='form-group'>
            <label for='event'>Event
                <ul id='eventSelector' style='padding:0;margin:0'>
EOD;
    $eventChosen = $eventSelected === "All" ? "chosen-all-button" : "unchosen-all-button";
    print "<a class='$eventChosen' href='/competition/newShowRecords.php?eventId=All&years=$yearsSelected&year=$yearFilter&show=$show'>All</a>";
    foreach ($events as $eventId => $eventName) {
        $eventChosen = $eventSelected == $eventId ? "style='color:#375e97'" : "";
        print "<li class='event-item'>";
        print "    <a class='tooltip' $eventChosen href='/competition/newShowRecords.php?eventId=$eventId&years=$yearsSelected&year=$yearFilter&show=$show'>";
        add_icon($eventName, "cubing-icon-lg");
        print "    <span class='eventTooltiptext'>$eventName</span></a>";
        print "</li>";
    }
    print <<<EOD
                </ul>
            </label>
        </div>
EOD;

    $allChosen = "chosen-button";
    $onlyChosen = "unchosen-button dropdown";
    $throughChosen = "unchosen-button dropdown";
    if ($yearsSelected === "Only") {
        $allChosen = "unchosen-button";
        $onlyChosen = "chosen-button dropdown";
    } else if ($yearsSelected === "Through") {
        $allChosen = "unchosen-button";
        $throughChosen = "chosen-button dropdown";
    }
    
    $onlyButtonText = $yearsSelected === "Only" ? $yearFilter : "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    $throughButtonText = $yearsSelected === "Through" ? $yearFilter : "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";

    print <<<EOD
        <div class='form-group' style='float:left'>
            <label for='years'>Years<br>
            <div style='display:inline'>
                <a class='$allChosen' href="/competition/newShowRecords.php?eventId=$eventSelected&years=All&show=$show" style='border-top-left-radius:4px;border-bottom-left-radius:4px'>All years</a><!--
             --><div class='$onlyChosen' style='display:inline'>Only $onlyButtonText
EOD;
    add_years_dropdown($eventSelected, $show, "Only");
    print <<<EOD
                 </div><!--
             --><div class='$throughChosen' style='display:inline;border-top-right-radius:4px;border-bottom-right-radius:4px'>Through $throughButtonText
EOD;
    add_years_dropdown($eventSelected, $show, "Through");
    print <<<EOD
                 </div>
            </div>
        </div>
        <div class='form-group' style='float:left'>
            &nbsp;
        </div>
EOD;

    // Set up search filter based on inputs
    $searchFilter = "";
    if ($yearsSelected === 'Through' && $yearFilter >= get_start_year() && $yearFilter <= get_current_year()) {
        $searchFilter = " AND yearId <= $yearFilter";
    }

    // Buttons
    $mixedChosen = $show === "Mixed" ? 'chosen-button' : 'unchosen-button';
    $slimChosen = $show === "Slim" ? 'chosen-button' : 'unchosen-button';
    $separateChosen = $show === "Separate" ? 'chosen-button' : 'unchosen-button';
    $historyChosen = $show === "History" ? 'chosen-button' : 'unchosen-button';
    $mixedHistoryChosen = $show === "Mixed history" ? 'chosen-button' : 'unchosen-button';

    print <<<EOD
        <div class='form-group'>
            <label for='show'>Show<br>
            <div style='display:inline'>
                <a class=$mixedChosen href="/competition/newShowRecords.php?eventId=$eventSelected&years=$yearsSelected&year=$yearFilter&show=Mixed" style='border-top-left-radius:4px;border-bottom-left-radius:4px'>Mixed</a><!--
             --><a class=$slimChosen href="/competition/newShowRecords.php?eventId=$eventSelected&years=$yearsSelected&year=$yearFilter&show=Slim">Slim</a><!--
             --><a class=$separateChosen href="/competition/newShowRecords.php?eventId=$eventSelected&years=$yearsSelected&year=$yearFilter&show=Separate">Separate</a><!--
             --><a class=$historyChosen href="/competition/newShowRecords.php?eventId=$eventSelected&years=$yearsSelected&year=$yearFilter&show=History">History</a><!--
             --><a class=$mixedHistoryChosen href="/competition/newShowRecords.php?eventId=$eventSelected&years=$yearsSelected&year=$yearFilter&show=Mixed history" style='border-top-right-radius:4px;border-bottom-right-radius:4px'>Mixed history</a>
            </div>
            <div class='ss-comp-hint'><b>Mixed</b>: singles and averages in one table. <b>Slim</b>: the best result only. <b>Separate</b>: singles and averages apart. <b>History</b>: every record ever set, in order. <b>Mixed history</b>: the same, singles and averages together.</div>
        </div>
EOD;

    if ($show === "Slim") {
        print <<<EOD
    <table class='results table-striped'>
        <tbody>
            <tr>
                <td class='L2'>Name</td>
                <td class='R2'>Single</td>
                <td class='C'>Event</td>
                <td class='R2'>Average</td>
                <td class='L2'>Name</td>
                <td class='F'>Solves</td>
            </tr>
EOD;
    } else if ($show === "Separate") {
        // "Single" before table
        print <<<EOD
    <table>
        <tbody>
            <tr>
                <td class='cubing-icon-2x'>Single</td>
            </tr>
        </tbody>
    </table>
EOD;
        print <<<EOD
    <table class='results table-striped'>
        <tbody>
            <tr>
                <td class='L2'>Event</td>
                <td class='R2'>Result</td>
                <td class='L2'>Name</td>
                <td class='C'>Competition Week</td>
EOD;
    }

    foreach ($events as $eventId => $eventName) {
        if ($eventSelected === "All" || $eventSelected === $eventId) {
            if ($show === "Mixed" || $show === "History") {
                //Header before actual table
                print <<<EOD
    <table>
        <tbody>
            <tr>
                <td class='eventLink'><a href='showEvents.php?eventId=$eventId&single=Single'>
EOD;
                add_icon_and_text($eventName, "cubing-icon-2x", "&nbsp;".$eventName);
                print <<<EOD
                </td>
            </tr>
            <tr>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>
EOD;
                print <<<EOD
    <table class='results table-striped'>
        <tbody>
            <tr>
EOD;
                if ($show === "Mixed") {
                    print <<<EOD
                    <td class='L2'>Type</td>
                    <td class='L2'>Name</td>
                    <td class='R2'>Result</td>
                    <td class='C'>Competition Week</td>
                    <td class='F'>Solves</td>
EOD;
                } else if ($show === "History") {
                    print <<<EOD
                    <td class='L2'>Date Circa</td>
                    <td class='R2'>Single</td>
                    <td class='R2'>Average</td>
                    <td class='L2'>Name</td>
                    <td class='C'>Competition Week</td>
                    <td class='F'>Solves</td>
EOD;
                }
                echo "</tr>";
            }

            $currentYear = get_current_year();
            $currentWeek = get_current_week();

            if ($show === "Mixed") {
                $queryBest = get_single_site_records($eventId, $searchFilter);
                if ($queryBest->num_rows > 0) {
                    $best = $queryBest->fetch_assoc()['best'];
                    for ($row_no = $queryBest->num_rows - 1; $row_no >= 0; $row_no--) {
                        $queryBest->data_seek($row_no);
                        $results = $queryBest->fetch_assoc();
                        if ($results['best'] == $best) {
                            output_record($results, null, $eventId, $eventName, "best", $show);
                        }
                    }
                }
                $queryAverage = get_average_site_records($eventId, $searchFilter);
                if ($queryAverage->num_rows > 0) {
                    $average = $queryAverage->fetch_assoc()['average'];
                    for ($row_no = $queryAverage->num_rows - 1; $row_no >= 0; $row_no--) {
                        $queryAverage->data_seek($row_no);
                        $results = $queryAverage->fetch_assoc();
                        if ($results['average'] == $average) {
                            output_record($results, null, $eventId, $eventName, "average", $show);
                        }
                    }
                }
            } else if ($show === "Slim") {
                $bestLastIndex = -1;
                $averageLastIndex = -1;

                // Since the queries below gives site records in descending order, include only those results that match the most recent best result,
                // since others have been superseded. This will give all ties.
                $queryBest = get_single_site_records($eventId, $searchFilter);
                if ($queryBest->num_rows > 0) {
                    $best = $queryBest->fetch_assoc()['best'];
                    ++$bestLastIndex;
                    while ($resultsBest = $queryBest->fetch_assoc()) {
                        if ($resultsBest['best'] == $best) {
                            ++$bestLastIndex;
                        }
                    }
                }
                $queryAverage = get_average_site_records($eventId, $searchFilter);
                if ($queryAverage->num_rows > 0) {
                    $average = $queryAverage->fetch_assoc()['average'];
                    ++$averageLastIndex;
                    while ($resultsAverage = $queryAverage->fetch_assoc()) {
                        if ($resultsAverage['average'] == $average) {
                            ++$averageLastIndex;
                        }
                    }
                }

                // Display ties oldest-first
                $first = true;
                while ($bestLastIndex >= 0 || $averageLastIndex >= 0) {
                    $resultsBest = null;
                    if ($bestLastIndex >= 0) {
                        $queryBest->data_seek($bestLastIndex);
                        $resultsBest = $queryBest->fetch_assoc();
                        --$bestLastIndex;
                    }
                    $resultsAverage = null;
                    if ($averageLastIndex >= 0) {
                        $queryAverage->data_seek($averageLastIndex);
                        $resultsAverage = $queryAverage->fetch_assoc();
                        --$averageLastIndex;
                    }
                    output_record($resultsBest, $resultsAverage, $eventId, $eventName, "both", $show, $first);
                    $first = false;
                }
            } else if ($show === "Separate") {
                // Show singles here; show averages in loop below the main loop
                $bestLastIndex = -1;

                // Since the queries below gives site records in descending order, include only those results that match the most recent best result,
                // since others have been superseded. This will give all ties.
                $queryBest = get_single_site_records($eventId, $searchFilter);
                if ($queryBest->num_rows > 0) {
                    $best = $queryBest->fetch_assoc()['best'];
                    ++$bestLastIndex;
                    while ($resultsBest = $queryBest->fetch_assoc()) {
                        if ($resultsBest['best'] == $best) {
                            ++$bestLastIndex;
                        }
                    }
                }

                // Display ties oldest-first
                $first = true;
                while ($bestLastIndex >= 0) {
                    $resultsBest = null;
                    if ($bestLastIndex >= 0) {
                        $queryBest->data_seek($bestLastIndex);
                        $resultsBest = $queryBest->fetch_assoc();
                        --$bestLastIndex;
                    }
                    output_record($resultsBest, null, $eventId, $eventName, "best", $show, $first);
                    $first = false;
                }
            } else if ($show === "History") {
                if (is_admin()) {
                    // Include any records from this week, to look for suspicious entries
                    $record = $mysqli->query("SELECT MIN(best) FROM records WHERE eventId = $eventId AND singleRecord = 'SR'")->fetch_array()['MIN(best)'];
                    $queryBest = $mysqli->query("SELECT yearId, weekId, userId, best FROM weeklyResults WHERE eventId = $eventId AND yearId = $currentYear AND weekId = $currentWeek AND best <= $record");
                    if ($queryBest) {
                        while ($results = $queryBest->fetch_array()) {
                            output_record($results, null, $eventId, $eventName, "best", $show);
                        }
                    }
                }
                $queryBest = get_single_site_records($eventId, $searchFilter);
                if ($queryBest) {
                    while ($results = $queryBest->fetch_array()) {
                        output_record($results, null, $eventId, $eventName, "best", $show);
                    }
                }
                if (is_admin() && is_average_event($eventId, $currentYear)) {
                    // Include any records from this week, to look for suspicious entries
                    $record = $mysqli->query("SELECT MIN(average) FROM records WHERE eventId = $eventId AND averageRecord = 'SR'")->fetch_array()['MIN(average)'];
                    $queryAverage = $mysqli->query("SELECT yearId, weekId, userId, average FROM weeklyResults WHERE eventId = $eventId AND yearId = $currentYear AND weekId = $currentWeek AND average <= $record");
                    if ($queryAverage) {
                        while ($results = $queryAverage->fetch_array()) {
                            output_record($results, null, $eventId, $eventName, "average", $show);
                        }
                    }
                }
                $queryAverage = get_average_site_records($eventId, $searchFilter);
                if ($queryAverage) {
                    while ($results = $queryAverage->fetch_array()) {
                        output_record($results, null, $eventId, $eventName, "average", $show);
                    }
                }
            }
            if ($show === "Mixed" || $show === "History") { // table closes within the loop for mixed and history styles
                print <<<EOD
        </tbody>
    </table>
EOD;
            }
        }
    }
    if ($show !== "Mixed" && $show !== "History") { // table closes after the loop for the other styles
        print <<<EOD
        </tbody>
    </table>
EOD;
    }
    
    if ($show === "Separate" && ($eventSelected === "All" || is_average_event($eventSelected, $currentYear))) {
        // Second pass for the averages for Separate
        // "Average" before table
        print <<<EOD
    <table>
        <tbody>
            <tr>
                <td class='cubing-icon-2x'>Average</td>
            </tr>
        </tbody>
    </table>
EOD;
        print <<<EOD
    <table class='results table-striped'>
        <tbody>
            <tr>
                <td class='L2'>Event</td>
                <td class='R2'>Result</td>
                <td class='L2'>Name</td>
                <td class='C'>Competition Week</td>
                <td class='F'>Solves</td>
            </tr>
EOD;
        foreach ($events as $eventId => $eventName) {
            if ($eventSelected === "All" || $eventSelected === $eventId) {
                $averageLastIndex = -1;

                // Since the queries below gives site records in descending order, include only those results that match the most recent average result,
                // since others have been superseded. This will give all ties.
                $queryAverage = get_average_site_records($eventId, $searchFilter);
                if ($queryAverage->num_rows > 0) {
                    $average = $queryAverage->fetch_assoc()['average'];
                    ++$averageLastIndex;
                    while ($resultsAverage = $queryAverage->fetch_assoc()) {
                        if ($resultsAverage['average'] == $average) {
                            ++$averageLastIndex;
                        }
                    }
                }

                // Display ties oldest-first
                $first = true;
                while ($averageLastIndex >= 0) {
                    $resultsAverage = null;
                    if ($averageLastIndex >= 0) {
                        $queryAverage->data_seek($averageLastIndex);
                        $resultsAverage = $queryAverage->fetch_assoc();
                        --$averageLastIndex;
                    }
                    output_record($resultsAverage, null, $eventId, $eventName, "average", $show, $first);
                    $first = false;
                }
            }
        }
        print <<<EOD
        </tbody>
    </table>
EOD;
    }
    
    if ($show === "Mixed history") {
        print <<<EOD
    <table class='results table-striped'>
        <tbody>
            <tr>
                <td class='L2'>Date Circa</td>
                <td class='L2'>Event</td>
                <td class='R2'>Single</td>
                <td class='R2'>Average</td>
                <td class='L2'>Name</td>
                <td class='C'>Competition Week</td>
            </tr>
EOD;
        if (is_admin()) {
            // Include any records from this week, to look for suspicious entries
            foreach ($events as $eventId => $eventName) {
                if ($eventSelected === "All" || $eventSelected == $eventId) {
                    $record = $mysqli->query("SELECT MIN(best) FROM records WHERE eventId = $eventId AND singleRecord = 'SR'")->fetch_array()['MIN(best)'];
                    $queryBest = $mysqli->query("SELECT yearId, weekId, userId, best FROM weeklyResults WHERE eventId = $eventId AND yearId = $currentYear AND weekId = $currentWeek AND best <= $record");
                    if ($queryBest) {
                        while ($results = $queryBest->fetch_array()) {
                            output_record($results, null, $eventId, $eventName, "best", $show);
                        }
                    }
                    $record = $mysqli->query("SELECT MIN(average) FROM records WHERE eventId = $eventId AND averageRecord = 'SR'")->fetch_array()['MIN(average)'];
                    $queryAverage = $mysqli->query("SELECT yearId, weekId, userId, average FROM weeklyResults WHERE eventId = $eventId AND yearId = $currentYear AND weekId = $currentWeek AND average <= $record");
                    if ($queryAverage) {
                        while ($results = $queryAverage->fetch_array()) {
                            output_record($results, null, $eventId, $eventName, "average", $show);
                        }
                    }
                }
            }
        }

        $queryBest = $mysqli->query("SELECT yearId, weekId, userId, eventId, best FROM records WHERE singleRecord = 'SR' $searchFilter ORDER BY yearId DESC, weekId DESC");
        $queryAverage = $mysqli->query("SELECT yearId, weekId, userId, eventId, average FROM records WHERE averageRecord = 'SR' $searchFilter ORDER BY yearId DESC, weekId DESC");
        $resultsBest = $queryBest->fetch_assoc();
        $resultsAverage = $queryAverage->fetch_assoc();
        while ($resultsBest || $resultsAverage) {
            $averageIsNewer = false;
            if ($resultsAverage) {
                if (!$resultsBest) {
                    $averageIsNewer = true;
                } elseif ($resultsAverage['yearId'] > $resultsBest['yearId']) {
                    $averageIsNewer = true;
                } elseif ($resultsAverage['yearId'] == $resultsBest['yearId'] && $resultsAverage['weekId'] > $resultsBest['weekId']) {
                    $averageIsNewer = true;
                }
            }
            if ($averageIsNewer) {
                $eventId = $resultsAverage['eventId'];
                if ($eventSelected === "All" || $eventSelected == $eventId) {
                    $eventName = $events->name($eventId);
                    output_record($resultsAverage, null, $eventId, $eventName, "average", $show);
                }
                $resultsAverage = $queryAverage->fetch_assoc();
            } else {
                $eventId = $resultsBest['eventId'];
                if ($eventSelected === "All" || $eventSelected == $eventId) {
                    $eventName = $events->name($eventId);
                    output_record($resultsBest, null, $eventId, $eventName, "best", $show);
                }   
                $resultsBest = $queryBest->fetch_assoc();
            }
        }
        print <<<EOD
        </tbody>
    </table>
EOD;
    }

    echo "</div>";
    
    function get_single_site_records($eventId, $searchFilter)
    {
        global $mysqli;

        return $mysqli->query("SELECT yearId, weekId, userId, best FROM records WHERE eventId = $eventId AND singleRecord = 'SR' $searchFilter ORDER BY yearId DESC, weekId DESC");
    }
    
    function get_average_site_records($eventId, $searchFilter)
    {
        global $mysqli;
        return $mysqli->query("SELECT yearId, weekId, userId, average FROM records WHERE eventId = $eventId AND averageRecord = 'SR' $searchFilter ORDER BY yearId DESC, weekId DESC");
    }

    function output_record($results, $results2, $eventId, $eventName, $type, $format, $first = true)
    {
        global $mysqli;

        // Collect the results
        $year = $results['yearId'];
        $week = $results['weekId'];
        $userId = $results['userId'];
        $userFullName = get_person_info($userId)['displayName'];
        $competitionName = get_competition_name($week, $year);
        $solveDetails = "";
        if ($type === 'average') {
            $queryDetails = $mysqli->query("SELECT solve1, solve2, solve3, solve4, solve5, result, multiBLD FROM weeklyResults WHERE weekId = $week AND yearId = $year AND eventId = $eventId AND userId = $userId");
            $row = $queryDetails->fetch_array();
            $solves = [1 => $row['solve1'], $row['solve2'], $row['solve3'], $row['solve4'], $row['solve5']];
            $solveDetails = get_solve_details($eventId, get_solve_count($eventId, $year), $solves, $row['result'], $row['multiBLD'], false);
            $record = get_average_output($eventId, $year, $results[$type]);
        } else if ($type === 'both' && isset($results2)) {
            $year2 = $results2['yearId'];
            $week2 = $results2['weekId'];
            $userId2 = $results2['userId'];
            $userFullName2 = get_person_info($userId2)['displayName'];
            $queryDetails = $mysqli->query("SELECT solve1, solve2, solve3, solve4, solve5, result, multiBLD FROM weeklyResults WHERE weekId = $week2 AND yearId = $year2 AND eventId = $eventId AND userId = $userId2");
            $row = $queryDetails->fetch_array();
            $solves = [1 => $row['solve1'], $row['solve2'], $row['solve3'], $row['solve4'], $row['solve5']];
            $solveDetails = get_solve_details($eventId, get_solve_count($eventId, $year2), $solves, $row['result'], $row['multiBLD'], false);
            $record2 = get_average_output($eventId, $year2, $results2['average']);
        } else if ($type === 'both' && !isset($results2)) {
            $record2 = "";
        }
        if ($type === 'best' || ($type === 'both' && isset($results))) {
            if ($eventId === 13) {
                $queryDetails = $mysqli->query("SELECT multiBLD FROM weeklyResults WHERE weekId = $week AND yearId = $year AND eventId = $eventId AND userId = $userId");
                $row = $queryDetails->fetch_array();
                $solveDetails = get_solve_details($eventId, 0, 0, 0, $row['multiBLD'], false);
            }
            $record = get_single_output_from_best($eventId, $results['best']);
        }
        
        // Display the results for this output line
        echo "<tr>";

        if ($format === "Mixed") {
            if ($type === "best") {
                echo "<td class='l'>Single</td>";
            } else {
                echo "<td class='l'>Average</td>";
            }
        } else if ($format === "Slim") {
            echo "<td class='userLink'><a href='showPersonalRecords.php?showRecords=$userId'>$userFullName</a></td>";
            print <<<EOD
                <td class='R2'>$record</td>
EOD;
            if ($first) {
                echo "<td class='eventLink'><a href='showEvents.php?eventId=$eventId&single=Single'>";
            } else {
                echo "<td class='c' style='color:gray'>";
            }
            add_icon_and_text($eventName, "cubint-icon-x", "&nbsp;".$eventName);
            echo "</td>";
            print <<<EOD
                <td class='R2'>$record2</td>
EOD;
            if (isset($results2)) {
                echo "<td class='userLink'><a href='showPersonalRecords.php?showRecords=$userId2'>$userFullName2</a></td>";
            } else {
                echo "<td class='c'></td>";
            }
        } else if ($format === "Separate") {
            if ($first) {
                echo "<td class='eventLink L2'><a href='showEvents.php?eventId=$eventId&single=Single'>";
            } else {
                echo "<td class='L2' style='color:gray'>";
            }
            add_icon_and_text($eventName, "cubint-icon-x", "&nbsp;".$eventName);
            echo "</td>";
            print <<<EOD
                <td class='R2'>$record</td>
EOD;
            echo "<td class='userLink'><a href='showPersonalRecords.php?showRecords=$userId'>$userFullName</a></td>";
        } else if ($format === "History") {
            $dto = new DateTime();
            $dto->setISODate($year, $week);
            $dto->modify('+6 days');
            $dateCirca = $dto->format('M d, Y');
            echo "<td class='L2'>".$dateCirca."</td>";
            if ($type === 'best') {
                print <<<EOD
                    <td class='R2'>$record</td>
                    <td class='R2'></td>
EOD;
            } else {
                print <<<EOD
                <td class='R2'></td>
                <td class='R2'>$record</td>
EOD;
            }
        } else if ($format === "Mixed history") {
            $dto = new DateTime();
            $dto->setISODate($year, $week);
            $dto->modify('+6 days');
            $dateCirca = $dto->format('M d, Y');
            echo "<td class='L2'>".$dateCirca."</td>";
            echo "<td class='eventLink L2'><a href='showEvents.php?eventId=$eventId&single=Single'>";
            add_icon_and_text($eventName, "cubint-icon-x", "&nbsp;".$eventName);
            echo "</td>";
            if ($type === 'best') {
                print <<<EOD
                    <td class='R2'>$record</td>
                    <td class='R2'></td>
EOD;
            } else {
                print <<<EOD
                <td class='R2'></td>
                <td class='R2'>$record</td>
EOD;
            }
        }

        if ($format !== "Slim" && $format !== "Separate") {
            echo "<td class='userLink'><a href='showPersonalRecords.php?showRecords=$userId'>$userFullName</a></td>";
        }
        
        if ($format === "Mixed") {
            echo "<td class='R2'>$record</td>";
        }

        if ($format !== "Slim") {
            echo "<td class='c'><a href='showWeeks.php?week=$week&year=$year&selectEvent=".($eventId)."'>$competitionName</a></td>";
        }

        if ($format !== "Mixed history") {
            echo "<td class='f'>$solveDetails</td>";
        }

        echo "</tr>";
    }
    
    function add_icon_and_text($eventName, $size, $text) {
        switch ($eventName) {
            case "2x2x2": echo '<span class="cubing-icon '.$size.' event-222">'.$text.'</span>'; break;
            case "3x3x3": echo '<span class="cubing-icon '.$size.' event-333">'.$text.'</span>'; break;
            case "4x4x4": echo '<span class="cubing-icon '.$size.' event-444">'.$text.'</span>'; break;
            case "5x5x5": echo '<span class="cubing-icon '.$size.' event-555">'.$text.'</span>'; break;
            case "6x6x6": echo '<span class="cubing-icon '.$size.' event-666">'.$text.'</span>'; break;
            case "7x7x7": echo '<span class="cubing-icon '.$size.' event-777">'.$text.'</span>'; break;
            case "2x2x2 blindfolded": echo '<span class="cubing-icon '.$size.' unofficial-222bf">'.$text.'</span>'; break;
            case "3x3x3 blindfolded": echo '<span class="cubing-icon '.$size.' event-333bf">'.$text.'</span>'; break;
            case "4x4x4 blindfolded": echo '<span class="cubing-icon '.$size.' event-444bf">'.$text.'</span>'; break;
            case "5x5x5 blindfolded": echo '<span class="cubing-icon '.$size.' event-555bf">'.$text.'</span>'; break;
            case "6x6x6 blindfolded": echo '<span class="cubing-icon '.$size.' unofficial-666bf">'.$text.'</span>'; break;
            case "7x7x7 blindfolded": echo '<span class="cubing-icon '.$size.' unofficial-777bf">'.$text.'</span>'; break;
            case "3x3x3 multiple blindfolded": echo '<span class="cubing-icon '.$size.' event-333mbf">'.$text.'</span>'; break;
            case "3x3x3 one-handed": echo '<span class="cubing-icon '.$size.' event-333oh">'.$text.'</span>'; break;
            case "3x3x3 With feet": echo '<span class="cubing-icon '.$size.' event-333ft">'.$text.'</span>'; break;
            case "3x3x3 Match the scramble": echo '<span class="cubing-icon '.$size.' unofficial-333mts">'.$text.'</span>'; break;
            case "3x3x3 Fewest moves": echo '<span class="cubing-icon '.$size.' event-333fm">'.$text.'</span>'; break;
            case "2-3-4 Relay": echo '<span class="cubing-icon '.$size.' unofficial-234relay">'.$text.'</span>'; break;
            case "2-3-4-5 Relay": echo '<span class="cubing-icon '.$size.' unofficial-2345relay">'.$text.'</span>'; break;
            case "2-3-4-5-6 Relay": echo '<span class="cubing-icon '.$size.' unofficial-23456relay">'.$text.'</span>'; break;
            case "2-3-4-5-6-7 Relay": echo '<span class="cubing-icon '.$size.' unofficial-234567relay">'.$text.'</span>'; break;
            case "Clock": echo '<span class="cubing-icon '.$size.' event-clock">'.$text.'</span>'; break;
            case "Megaminx": echo '<span class="cubing-icon '.$size.' event-minx">'.$text.'</span>'; break;
            case "Pyraminx": echo '<span class="cubing-icon '.$size.' event-pyram">'.$text.'</span>'; break;
            case "Square-1": echo '<span class="cubing-icon '.$size.' event-sq1">'.$text.'</span>'; break;
            case "Skewb": echo '<span class="cubing-icon '.$size.' event-skewb">'.$text.'</span>'; break;
            case "Kilominx": echo '<span class="cubing-icon '.$size.' unofficial-kilominx">'.$text.'</span>'; break;
            case "Mini Guildford": echo '<span class="cubing-icon '.$size.' unofficial-miniguild">'.$text.'</span>'; break;
            case "Magic": echo '<span class="cubing-icon '.$size.' event-magic">'.$text.'</span>'; break;
            case "Master Magic": echo '<span class="cubing-icon '.$size.' event-mmagic">'.$text.'</span>'; break;
            case "Snake": echo '<span class="cubing-icon '.$size.' event-minx">'.$text.'</span>'; break;
            case "4x4x4 Fewest Moves": echo '<span class="cubing-icon '.$size.' event-333fm">'.$text.'</span>'; break;
            case "Redi Cube": echo '<span class="cubing-icon '.$size.' unofficial-redi">'.$text.'</span>'; break;
            case "Master Pyraminx": echo '<span class="cubing-icon '.$size.' unofficial-mpyram">'.$text.'</span>'; break;
            case "15 Puzzle": echo '<span class="cubing-icon '.$size.' unofficial-15puzzle">'.$text.'</span>'; break;
            case "Speed Fewest Moves": echo '<span class="cubing-icon '.$size.' unofficial-speedfmc">'.$text.'</span>'; break;
            case "Mirror Blocks": echo '<span class="cubing-icon '.$size.' unofficial-mirror">'.$text.'</span>'; break;
            case "Curvy Copter": echo '<span class="cubing-icon '.$size.' unofficial-curvy">'.$text.'</span>'; break;
            case "Face-Turning Octahedron": echo '<span class="cubing-icon '.$size.' unofficial-fto">'.$text.'</span>'; break;
        }
    }
    
    function add_years_dropdown($eventSelected, $show, $type) {
        echo "<div class='dropdown-content'>";
        for ($i = get_start_year(); $i <= get_current_year(); ++$i) 
        {
            echo "<a href='/competition/newShowRecords.php?eventId=$eventSelected&years=$type&year=$i&show=$show'>$type $i</a><br>";
        }
        echo "</div>";
    }
