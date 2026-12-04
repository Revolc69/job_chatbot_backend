import sys
import json
import re

def evaluate_skills():
    if len(sys.argv) < 3:
        print(json.dumps({"success": False, "conclusion": "Error: Missing arguments passed to Python."}))
        return

    user_skills_raw = sys.argv[1].lower()
    job_desc = sys.argv[2].lower()

    # 1. Parse user skills into a clean set
    user_skills = set([s.strip() for s in user_skills_raw.split(',') if s.strip()])

    # 2. Extract potential tech requirements from the job description
    # Looking for common technical terms, languages, or tools mentioned in the text
    potential_techs = [
        'python', 'java', 'c++', 'c#', 'c', 'r', 'matlab', 'sql', 
        'azure', 'aws', 'spark', 'react', 'node.js', 'docker', 
        'kubernetes', 'tableau', 'power bi', 'scala', 'hadoop'
    ]

    job_requirements = set()
    for tech in potential_techs:
        # Use word boundary matching to avoid partial overlaps (e.g. 'r' matching inside words)
        pattern = r'\b' + re.escape(tech) + r'\b'
        if re.search(pattern, job_desc):
            job_requirements.add(tech.upper())

    user_skills_upper = set([s.upper() for s in user_skills])

    # If no strict tech tags were auto-detected, fall back to checking if they provided any valid input
    if not job_requirements:
        passed = len(user_skills) > 0
        conclusion = "✅ PASSED: Your skills match the general profile requirements for this listing." if passed else "❌ NOT PASSED: Please provide relevant skills."
        print(json.dumps({"success": True, "passed": passed, "conclusion": conclusion}))
        return

    # 3. Perform strict comparison
    matched = job_requirements.intersection(user_skills_upper)
    missing = job_requirements.difference(user_skills_upper)

    # Calculate match percentage
    match_ratio = len(matched) / len(job_requirements)
    passed = match_ratio >= 0.5  # Must match at least 50% of the explicitly found requirements

    # Build clear, professional output explanation
    matched_str = ", ".join(matched) if matched else "None"
    missing_str = ", ".join(missing) if missing else "None"

    if passed and len(missing) == 0:
        conclusion = f"✅ PASSED (Strong Match): You possess all required technical skills detected in this listing ({matched_str})."
    elif passed:
        conclusion = f"⚠️ PARTIAL MATCH: You matched key requirements ({matched_str}), but are missing: {missing_str}."
    else:
        conclusion = f"❌ NOT PASSED: This job requires core technical skills you did not list (Required: {', '.join(job_requirements)} | You provided: {matched_str if matched else 'None'})."

    print(json.dumps({
        "success": True,
        "passed": passed,
        "matchedCount": len(matched),
        "conclusion": conclusion
    }))

if __name__ == '__main__':
    evaluate_skills()