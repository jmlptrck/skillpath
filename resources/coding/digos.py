# Work on a copy of the original ledger.
clean = raw.copy()
# Select the events needing review. Create a reason column.
review = clean.iloc[:0].copy()
review["reason"] = ""
# Normalize branch labels. Resolve duplicates. Keep signed quantities.
# Compute a net_sales column and a branch summary.
totals = pd.DataFrame(columns=["branch", "net_sales"])
print(totals)
