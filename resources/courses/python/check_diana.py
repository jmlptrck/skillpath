"""Check the teaching implementation against a separate hand trace and distances."""
import numpy as np
from diana import diana


def check():
    data = np.array([[0], [1], [3], [10], [11], [12]])
    labels, history = diana(data, 6)
    assert history == [
        [[0, 1, 2], [3, 4, 5]],
        [[0, 1], [2], [3, 4, 5]],
        [[0, 1], [2], [3], [4, 5]],
        [[0], [1], [2], [3], [4, 5]],
        [[0], [1], [2], [3], [4], [5]],
    ]
    assert labels.tolist() == list(range(6))
    # The largest diameter may belong to a smaller cluster.
    assert diana([[0],[5],[20],[21],[22],[23]], 3)[1][-1] == [[0],[1],[2,3,4,5]]
    assert diana([[1],[1],[1]], 3)[1][0] == [[0],[1,2]]
    for X, k in [([[1]], 0), ([[1]], 2), ([[float("nan")]], 1), ([1], 1), ([], 1)]:
        try:
            diana(X, k)
        except ValueError:
            continue
        raise AssertionError((X, k))
    rng = np.random.default_rng(7)
    for n in range(2, 16):
        X = rng.uniform(size=(n, 3))
        _, splits = diana(X, n)
        for k in range(1, n+1):
            labels, history = diana(X, k)
            assert splits[:k-1] == history
            assert sorted(labels.tolist()) == sorted(i for i,g in enumerate(history[-1] if history else [X]) for _ in g)
            assert len(set(labels)) == k
    print("DIANA splits, ties, invalid inputs and nested cuts passed")


if __name__ == "__main__":
    check()
