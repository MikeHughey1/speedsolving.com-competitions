<?php
    require_once 'head.php';

    $week = filter_input(INPUT_GET, 'week', FILTER_VALIDATE_INT);
    $year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
    $option = filter_input(INPUT_GET, 'option', FILTER_VALIDATE_INT);

    $filename = "SS_".date("omd")."PART".$option.".sql";
    
    $exportFile = fopen($filename, "wb");
    // Byte order marker seems to be causing problems for MySQL Workbench, so temporarily removing it.
    /*
    fwrite($exportFile, "\xEF\xBB\xBF");
     */
    fwrite($exportFile, "-- ".date(DATE_ATOM)."\n");
    fwrite($exportFile, "-- ".$filename."\n");
    fwrite($exportFile, "-- Also read the README.md\n");
    fwrite($exportFile, "--\n\n");
    
    echo $week.",".$year.",".$option."<br>";
    
    $tables = $mysqli->query("SHOW TABLES");
    while ($row = $tables->fetch_row()) {
        foreach ($row as $name => $value) {
            $table = $value;
        }
        $descriptions = $mysqli->query("DESCRIBE ".$table);
        $numColumns = $descriptions->num_rows;
        $columnNumber = 0;
        if ($option == 0) {
            fwrite($exportFile, "\n");
            fwrite($exportFile, "DROP TABLE IF EXISTS `$table`;\n");
            fwrite($exportFile, "CREATE TABLE `$table` (\n");
            while ($row2 = $descriptions->fetch_assoc()) {
                foreach ($row2 as $name => $value) {
                    if ($name == 'Field') {
                        fwrite($exportFile, "  `$value`");
                    } elseif ($name == 'Type') {
                        fwrite($exportFile, " $value");
                    } elseif ($name == 'Null' && $value == 'NO') {
                        fwrite($exportFile, " NOT NULL");
                    } elseif ($name == 'Default' && $value != '') {
                        fwrite($exportFile, " DEFAULT '$value'");
                    }
                }
                if (++$columnNumber < $numColumns) {
                    fwrite($exportFile, ",");
                }
                fwrite($exportFile, "\n");
            }
            fwrite($exportFile, ") COLLATE utf8mb4_unicode_ci;\n\n");
        }

        if ($option == 0 && $table != "weeklyResults") {
            $condition = "";
            fwrite($exportFile, "INSERT INTO `$table` VALUES\n");
            $values = $mysqli->query("SELECT * FROM ".$table.$condition);
            $numRows = $values->num_rows;
            echo "rows:".$numRows."<br>";
            $rowNumber = 0;
            while ($row3 = $values->fetch_row()) {
                fwrite($exportFile, "(");
                for ($currentColumn = 0; $currentColumn < $numColumns; ++$currentColumn) {
                    $value = $mysqli->real_escape_string($row3[$currentColumn]);
                    fwrite($exportFile, "'".$value."'");
                    if ($currentColumn < $numColumns - 1) {
                        fwrite($exportFile, ",");
                    } else if (++$rowNumber < $numRows) {
                        fwrite($exportFile, "),\n");
                    } else {
                        fwrite($exportFile, ");\n\n");
                    }
                }
            }
        } else if ($option > 0 && $table == "weeklyResults") {
            // $option = 1: first batch; $option = 2: second batch
            // Might need to add to this later if it gets too big.
            // Might want to make it so current year always goes separately so quicker dump can be obtained of just the changes.
            // Will always need to dump $option = 0 to get scrambles and FMC results, since they are constantly changing.
            $startYear = 2007;
            $endYear = 2022;
            if ($option > 1) {
                $startYear = 2023;
                $endYear = get_current_year();
            }
            fwrite($exportFile, "INSERT INTO `$table` VALUES\n");
            for ($year = $startYear; $year <= $endYear; ++$year) {
                $condition = " WHERE yearId = $year";
                $values = $mysqli->query("SELECT * FROM ".$table.$condition);
                $numRows = $values->num_rows;
                echo "rows:".$numRows."<br>";
                $rowNumber = 0;
                while ($row3 = $values->fetch_row()) {
                    fwrite($exportFile, "(");
                    for ($currentColumn = 0; $currentColumn < $numColumns; ++$currentColumn) {
                        $value = $mysqli->real_escape_string($row3[$currentColumn]);
                        fwrite($exportFile, "'".$value."'");
                        if ($currentColumn < $numColumns - 1) {
                            fwrite($exportFile, ",");
                        } else if (++$rowNumber == $numRows && $year == $endYear) {
                            fwrite($exportFile, ");\n\n");
                        } else if ($rowNumber <= $numRows) {
                            fwrite($exportFile, "),\n");
                        }
                    }
                }
            }
        }
     }
    fclose($exportFile);

    /*
     * Decided not to zip on the server because it takes extra processing time - it's less stressful on the system to download the whole file to my server, zip it there, then upload it back.
    $zip = new ZipArchive();
    if (($code = $zip->open("./".$filename.".zip", ZipArchive::CREATE | ZipArchive::OVERWRITE)) !== TRUE) {
        exit("cannot open ./".$filename.".zip\ncode".$code."\n");
    }
    $zip->addFile($filename);
    $zip->close();
    */