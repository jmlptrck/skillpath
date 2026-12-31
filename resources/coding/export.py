# Run after your analysis to create the files for SkillPath.
import json
from pathlib import Path

def records(frame):
    return json.loads(frame.to_json(orient="records"))

clean.to_csv("clean.csv", index=False)
review.to_csv("review.csv", index=False)
result = {"version": dataset_version, "raw": records(raw), "clean": records(clean),
          "review": records(review), "totals": records(totals)}
Path("result.json").write_text(json.dumps(result), encoding="utf-8")
print("Upload result.json in SkillPath. Keep clean.csv and review.csv for your records.")
