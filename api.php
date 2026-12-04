<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$action = isset($_GET['action']) ? $_GET['action'] : '';
$csvFile = __DIR__ . '/data/processed/JobsDataset_cleaned.csv';

if (!file_exists($csvFile)) {
    echo json_encode(["success" => false, "message" => "Dataset not found on server."]);
    exit;
}

// 1. Search for a job by title or query category
if ($action === 'search') {
    $searchQuery = isset($_GET['query']) ? strtolower(trim($_GET['query'])) : '';
    
    if (($handle = fopen($csvFile, "r")) !== FALSE) {
        $header = fgetcsv($handle); // Skip header row
        $matchedJob = null;
        
        while (($data = fgetcsv($handle)) !== FALSE) {
            $queryCat = $data[1] ?? '';
            $jobTitle = $data[2] ?? '';
            $description = $data[3] ?? '';
            
            // Search match condition
            if (strpos(strtolower($jobTitle), $searchQuery) !== false || strpos(strtolower($queryCat), $searchQuery) !== false) {
                $matchedJob = [
                    "title" => $jobTitle,
                    "description" => $description,
                    "category" => $queryCat
                ];
                break; 
            }
        }
        fclose($handle);
        
        if ($matchedJob) {
            echo json_encode(["success" => true, "job" => $matchedJob]);
        } else {
            echo json_encode(["success" => false, "message" => "No matching IT job found in the dataset."]);
        }
    }
} 
// 2. Classify user skills against the job description with strict requirement validation
elseif ($action === 'classify') {
    $userSkills = isset($_POST['skills']) ? strtolower(trim($_POST['skills'])) : '';
    $jobDesc = isset($_POST['description']) ? strtolower(trim($_POST['description'])) : '';
    
    // Convert user inputs into a clean array of unique skills
    $skillsArray = array_unique(array_filter(array_map('trim', explode(',', $userSkills))));
    
    // Common core IT keywords to check against the description text
    $commonTechs = [
        'python', 'java', 'c++', 'c#', 'c', 'r', 'matlab', 'sql', 
        'azure', 'aws', 'spark', 'react', 'node', 'docker', 
        'kubernetes', 'tableau', 'power bi', 'scala', 'hadoop'
    ];
    
    $requiredFoundInJob = [];
    $matchedUserSkills = [];
    $missingRequiredSkills = [];

    // Find what technical skills are actually relevant/mentioned in this job description
    foreach ($commonTechs as $tech) {
        if (strpos($jobDesc, $tech) !== false) {
            $requiredFoundInJob[] = $tech;
        }
    }

    // Check which of the required skills the user actually provided
    foreach ($requiredFoundInJob as $reqTech) {
        if (in_array($reqTech, $skillsArray)) {
            $matchedUserSkills[] = strtoupper($reqTech);
        } else {
            $missingRequiredSkills[] = strtoupper($reqTech);
        }
    }

    $totalRequired = count($requiredFoundInJob);
    $totalMatched = count($matchedUserSkills);

    // Strict evaluation logic:
    if ($totalRequired > 0) {
        $matchPercentage = ($totalMatched / $totalRequired) * 100;
        // Require at least 50% match of the detected required tech, or at least 2 matching skills
        $passed = ($matchPercentage >= 50 || $totalMatched >= 2);
    } else {
        $passed = ($totalMatched >= 2);
    }

    // Construct a professional, transparent conclusion
    if ($passed && count($missingRequiredSkills) === 0) {
        $conclusion = "✅ PASSED (Strong Match): You possess all required technical skills detected in this listing (" . implode(', ', $matchedUserSkills) . ").";
    } elseif ($passed) {
        $conclusion = "⚠️ PARTIAL MATCH: You matched key requirements (" . implode(', ', $matchedUserSkills) . "), but are missing: " . implode(', ', $missingRequiredSkills) . ".";
    } else {
        $conclusion = "❌ NOT PASSED: This job requires core technical skills you did not list (Required: " . implode(', ', array_map('strtoupper', $requiredFoundInJob)) . ").";
    }
    
    echo json_encode([
        "success" => true,
        "passed" => $passed,
        "matchedCount" => $totalMatched,
        "conclusion" => $conclusion
    ]);
} 
else {
    echo json_encode(["success" => false, "message" => "Invalid action specified."]);
}
?>