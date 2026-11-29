import argparse, json, os, sys
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
import sympy as sp

def safe_eval(fn, arr):
    return np.array([float(fn(float(v))) for v in arr], dtype=float)

def save_plot(path, fig):
    if not path:
        return
    os.makedirs(os.path.dirname(os.path.abspath(path)), exist_ok=True)
    fig.tight_layout()
    fig.savefig(path, dpi=130, bbox_inches="tight")
    plt.close(fig)

def main():
    p = argparse.ArgumentParser()
    p.add_argument("--mode", choices=["eval", "root", "integral"], default="eval")
    p.add_argument("--method", choices=["riemann", "trapesium", "simpson"], default="simpson")
    p.add_argument("--expr", required=True)
    p.add_argument("--x0", type=float, default=0.0)
    p.add_argument("--xn", type=float, default=5.0)
    p.add_argument("--steps", type=int, default=20)
    p.add_argument("--plot-out", default="")
    a = p.parse_args()
    x = sp.symbols("x")
    try:
        f_sym = sp.sympify(a.expr)
        fn = sp.lambdify(x, f_sym, "numpy")
        fig, ax = plt.subplots(figsize=(6.2, 3.8))
        ax.axhline(0, color="#64748b", lw=0.9)
        ax.axvline(0, color="#64748b", lw=0.9)
        ax.grid(True, linestyle="--", alpha=0.4)
        ax.set_xlabel("x")
        ax.set_ylabel("y")

        if a.mode == "eval":
            df = sp.diff(f_sym, x)
            dfn = sp.lambdify(x, df, "numpy")
            x_fine = np.linspace(a.x0, a.xn, max(120, a.steps * 4))
            y_f = safe_eval(fn, x_fine)
            y_df = safe_eval(dfn, x_fine)
            fx0, dfx0 = float(fn(a.x0)), float(dfn(a.x0))
            ax.plot(x_fine, y_f, color="#1d4ed8", lw=2.2, label="f(x)")
            ax.plot(x_fine, y_df, color="#d97706", lw=1.8, linestyle="--", label="f'(x)")
            span = max(0.5, 0.25 * abs(a.xn - a.x0))
            xt = np.linspace(a.x0 - span, a.x0 + span, 30)
            ax.plot(xt, fx0 + dfx0 * (xt - a.x0), color="#dc2626", lw=1.4, linestyle=":", label="Garis singgung di x0")
            ax.scatter([a.x0], [fx0], color="#dc2626", s=55, zorder=5)
            ax.set_title(f"Evaluasi & Turunan: f({a.x0}) = {round(fx0, 4)}", fontsize=10, fontweight="bold")
            ax.legend(fontsize=8)
            res = {
                "hasil_utama": f"f({a.x0}) = {round(fx0, 4)} | f'({a.x0}) = {round(dfx0, 4)}",
                "turunan_latex": f"f'(x) = {sp.latex(df)}",
                "ringkasan": f"Kurva f(x), turunan f'(x), & garis singgung pada [{a.x0}, {a.xn}]",
            }
        elif a.mode == "root":
            df = sp.diff(f_sym, x)
            dfn = sp.lambdify(x, df, "numpy")
            xk = a.x0
            hist = []
            for _ in range(max(5, min(50, a.steps))):
                fx, dfx = float(fn(xk)), float(dfn(xk))
                hist.append((xk, fx))
                if abs(dfx) < 1e-9 or abs(fx) < 1e-7:
                    break
                xk = xk - fx / dfx
            x_star, fx_star = hist[-1]
            xs_h = [pt[0] for pt in hist]
            lo, hi = min(xs_h), max(xs_h)
            pad = max(1.0, 0.35 * (hi - lo))
            x_fine = np.linspace(lo - pad, hi + pad, 200)
            ax.plot(x_fine, safe_eval(fn, x_fine), color="#1d4ed8", lw=2.2, label="f(x)")
            ax.axhline(0, color="#dc2626", lw=1.1, linestyle="--", label="y = 0")
            for idx in range(len(hist) - 1):
                x_i, y_i = hist[idx]
                x_next = hist[idx + 1][0]
                ax.plot([x_i, x_i], [0, y_i], color="#059669", lw=1.0, linestyle=":")
                ax.plot([x_i, x_next], [y_i, 0], color="#059669", lw=1.3, alpha=0.85,
                        label="Iterasi Newton" if idx == 0 else None)
            ax.scatter([x_star], [fx_star], color="#dc2626", marker="*", s=140, zorder=6,
                       label=f"Akar x* = {round(x_star, 5)}")
            ax.set_title(f"Newton-Raphson: Akar x* = {round(x_star, 5)} ({len(hist)} iterasi)", fontsize=10, fontweight="bold")
            ax.legend(fontsize=8)
            res = {
                "hasil_utama": f"Akar x* = {round(x_star, 5)}",
                "turunan_latex": f"f'(x) = {sp.latex(df)}",
                "ringkasan": f"Konvergen dari x0={a.x0} dalam {len(hist)} iterasi (f(x*)={round(fx_star, 6)})",
            }
        else:  # mode integral: int_{x0}^{xn} f(x) dx [riemann | trapesium | simpson]
            n = max(4, min(100, a.steps))
            if a.method == "simpson" and n % 2 == 1:
                n += 1
            xs = np.linspace(a.x0, a.xn, n + 1)
            ys = safe_eval(fn, xs)
            h = (a.xn - a.x0) / n
            x_fine = np.linspace(a.x0, a.xn, 240)
            y_fine = safe_eval(fn, x_fine)
            ax.plot(x_fine, y_fine, color="#1d4ed8", lw=2.2, label="f(x)")

            if a.method == "riemann":
                mids = 0.5 * (xs[:-1] + xs[1:])
                y_mids = safe_eval(fn, mids)
                luas = float(np.sum(y_mids) * h)
                ax.bar(mids, y_mids, width=h, alpha=0.32, color="#0ea5e9", edgecolor="#0284c7", lw=0.8, label=f"Partisi Riemann ({n})")
            elif a.method == "trapesium":
                luas = float((0.5 * ys[0] + np.sum(ys[1:-1]) + 0.5 * ys[-1]) * h)
                for i in range(n):
                    ax.fill([xs[i], xs[i], xs[i + 1], xs[i + 1]], [0, ys[i], ys[i + 1], 0],
                            alpha=0.30, color="#10b981", edgecolor="#047857", lw=0.8,
                            label=f"Partisi Trapesium ({n})" if i == 0 else None)
            else:  # simpson 1/3
                luas = float((ys[0] + ys[-1] + 4 * np.sum(ys[1:-1:2]) + 2 * np.sum(ys[2:-2:2])) * h / 3.0)
                ax.fill_between(x_fine, 0, y_fine, alpha=0.28, color="#6366f1", label=f"Area Simpson 1/3 ({n} partisi)")
                ax.scatter(xs, ys, color="#4338ca", s=16, zorder=4)

            ax.set_title(f"Integral {a.method.upper()}: I = {round(luas, 5)} ({n} partisi)", fontsize=10, fontweight="bold")
            ax.legend(fontsize=8)
            res = {
                "hasil_utama": f"I = {round(luas, 5)}",
                "turunan_latex": f"\\int_{{{a.x0}}}^{{{a.xn}}} \\left({sp.latex(f_sym)}\\right)\\,dx \\approx {round(luas, 5)}",
                "ringkasan": f"Integral {a.method.upper()} ({n} partisi, h={round(h, 3)})",
            }

        save_plot(a.plot_out, fig)
        print(json.dumps({"mode": a.mode, "ekspresi": a.expr, **res}))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
        sys.exit(1)

if __name__ == "__main__":
    main()
