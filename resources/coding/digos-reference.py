clean = raw.drop_duplicates().copy()
clean["branch"] = clean["branch"].str.strip().str.title()
review = clean[clean.unit_price.isna()].copy()
review["reason"] = "Missing price"
clean = clean[clean.unit_price.notna()].copy()
clean["net_sales"] = clean.quantity * clean.unit_price
totals = clean.groupby("branch", as_index=False)["net_sales"].sum()
print(totals)
