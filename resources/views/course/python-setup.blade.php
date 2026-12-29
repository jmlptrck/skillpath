<details id="start" @if ($lesson->position % 1000 === 1) open @endif>
    <summary>Where to work</summary>
    <p>Start with paper and a calculator if Python is new to you. To try the examples immediately, open a new Google Colab notebook and paste one example into an empty code cell. Press Shift+Enter. Use only the fictional course records online.</p>
    <p>For offline practice, install Python 3.12 for Windows with the launcher from python.org. Extract the entire module package to a new practice folder outside SkillPath. Open PowerShell there. Run these commands one at a time while connected.</p>
    <pre><code class="language-powershell">py -3.12 --version
py -3.12 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m jupyterlab</code></pre>
    <p>The first command checks the version. The second creates an isolated environment. The third installs the listed packages there. Reuse the last command to start JupyterLab offline. Choose Python 3 in the launcher for a new notebook. Use a new cell for each example and restart the kernel before checking the full sequence.</p>
    <p>Open SETUP.md for Jupyter Notebook and Colab instructions. The case notebooks include code explained in Module 3. In earlier lessons, start by reading the tables and reasoning about the results.</p>
    @if ($lesson->module->number >= 6)
        @if ($lesson->module->number >= 9)
            <p>Use scikit-learn 1.7.2 for the encoding and scaling examples. Its import name is <code>sklearn</code>. Refit a transformer only on training records.</p>
        @endif
        <p>These examples use Pandas 2.3.3 and openpyxl 3.1.5 with Python 3.12. If reusing a previous environment, install this module’s requirements and restart the kernel. Use a clean practice folder for reports.</p>
    @elseif ($lesson->module->number === 5)
        <p>The package installs NumPy 2.3.5. In a fresh cell check the version below. If you reused an earlier environment, run the installation command with this module's requirements and restart your kernel.</p>
        <pre><code class="language-python">import numpy as np
print(np.__version__)</code></pre>
    @endif
    @if ($lesson->slug === 'py-environment')
        <details>
            <summary>Diagnose a missing module</summary>
            <p>Try this intentional spelling mistake in a separate cell.</p>
            <pre><code class="language-python">import statistiks</code></pre>
            <p>In the course environment the error reads <code>ModuleNotFoundError: No module named 'statistiks'</code>. Check the spelling before installing anything. The standard library includes <code>statistics</code>. Use the correct name below and expect 15.</p>
            <pre><code class="language-python">import statistics
print(statistics.mean([10, 20]))</code></pre>
            <p>The first line imports the library. The dot selects its mean function, which sums the input values and divides by their count. If an external library still fails, check the notebook kernel and the environment where it was installed.</p>
        </details>
    @endif
</details>
<a class="action" download href="{{ $download('module-'.$lesson->module->number.'.zip') }}">Download module {{ $lesson->module->number }} · Notebooks, CSVs and setup</a>
