# SkillPath business analytics

Extract the entire ZIP to a new practice folder. Keep each notebook beside its CSV. Open PowerShell in that folder. These exercises were designed for Python 3.12. The Windows Python launcher must be available as py. Install Python from python.org if needed.

```powershell
py -3.12 --version
py -3.12 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m jupyterlab
```

The first installation needs network access. Reuse the environment for later sessions. JupyterLab opens a local browser tab. Open the guided notebook first. Run a cell with Shift+Enter and look at its output before continuing. Use Kernel → Restart Kernel and Run All Cells to check that nothing depends on earlier experiments. In the same environment, use `.\.venv\Scripts\python.exe -m notebook` for Jupyter Notebook instead. Both can run locally after installation.

For Google Colab upload the notebook, then use the Files panel to upload its CSV into the runtime working directory. Use only the synthetic teaching files. A new runtime may require uploading the CSV again. The code reads relative paths. Modules 1 through 4 use the standard library. Module 5 also uses NumPy 2.3.5. Restart the runtime after changing a library version. Colab requires an internet connection.

From Module 6, use pandas 2.3.3 and openpyxl 3.1.5 for Excel examples. Open the notebook with the same Python environment where you installed the requirements. A different kernel may have different data types or missing packages.

For Module 9 use scikit-learn 1.7.2. Its Python import name is sklearn. From Module 12 use Matplotlib 3.10.8, Seaborn 0.13.2 and Plotly 6.5.0. Reinstall requirements from the new ZIP when reusing an earlier environment, then restart the kernel.

Keep a separate untouched copy of each CSV. Change a copy of a notebook for practice. Explain the business rule, reconcile the numbers, then compare your result with the reference section. Only run files from a trusted source. All names and transactions in this package are fictional.
