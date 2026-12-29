"""Divisive analysis with Euclidean dissimilarity, for small teaching datasets."""
import numpy as np
def diana(X, k):
    X = np.asarray(X, dtype=float)
    if X.ndim != 2 or not X.shape[1] or not np.isfinite(X).all():
        raise ValueError("Supply a finite feature matrix")
    if not isinstance(k, int) or not 1 <= k <= len(X):
        raise ValueError("Check the requested cluster count")
    D = np.linalg.norm(X[:, None, :] - X[None, :, :], axis=2)
    groups = [list(range(len(X)))]
    history = []
    def diameter(g):
        return D[np.ix_(g, g)].max()
    def average(i, g):
        return D[i, [j for j in g if j != i]].mean()
    while len(groups) < k:
        old = max((g for g in groups if len(g) > 1), key=diameter)
        groups.remove(old)
        start = max(old, key=lambda i: average(i, old))
        splinter = [start]
        old.remove(start)
        while len(old) > 1:
            gains = [average(i, old) - average(i, splinter) for i in old]
            if max(gains) <= 0:
                break
            splinter.append(old.pop(int(np.argmax(gains))))
        groups.extend([old, sorted(splinter)])
        groups.sort(key=min)
        history.append([g.copy() for g in groups])
    labels = np.empty(len(X), dtype=int)
    for label, group in enumerate(groups):
        labels[group] = label
    return labels, history
