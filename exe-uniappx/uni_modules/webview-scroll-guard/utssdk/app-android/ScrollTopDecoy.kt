// 原生 Kotlin 混编实现：状态栏“回顶诱饵”
package uts.sdk.modules.webviewScrollGuard

import android.app.Activity
import android.content.Context
import android.graphics.Color
import android.os.Looper
import android.util.Log
import android.view.View
import android.view.ViewGroup

/**
 * 在页面内容容器最前面插入两个不可见 ViewGroup，让 HyperOS / MIUI 的
 * “点击状态栏回到顶部”遍历提前命中并停止，避免系统对 web-view 反射调用
 * loadUrl("javascript:...") 导致页面重载白屏。
 *
 * 系统判定“可滚动 View”的条件（MIUI 反编译结果）：
 * 1. 是 ViewGroup，且 computeVerticalScrollRange() > 0；
 * 2. getGlobalVisibleRect 可见，且高度 >= 屏幕高度 / 3（否则视为不可见）；
 * 3. canScrollVertically(-1) 或 computeVerticalScrollOffset() > 0；
 * 并且收集到 2 个可滚动 View 后立即停止遍历。
 */
object ScrollTopDecoy {

    private const val TAG = "ScrollTopDecoy"
    private const val DECOY_TAG = "scroll_top_decoy"
    private const val DECOY_WIDTH_DP = 4

    fun install(activity: Activity): Boolean {
        return try {
            if (Looper.myLooper() == Looper.getMainLooper()) {
                installInternal(activity)
            } else {
                activity.runOnUiThread {
                    try {
                        installInternal(activity)
                    } catch (t: Throwable) {
                        Log.e(TAG, "install failed on ui thread", t)
                    }
                }
                true
            }
        } catch (t: Throwable) {
            Log.e(TAG, "install failed", t)
            false
        }
    }

    private fun installInternal(activity: Activity): Boolean {
        return try {
            val decorView = activity.window?.decorView ?: return false
            val content = decorView.findViewById<ViewGroup>(android.R.id.content) ?: return false

            if (hasDecoy(content)) {
                return true
            }

            val metrics = activity.resources.displayMetrics
            val widthPx = dpToPx(DECOY_WIDTH_DP, metrics.density)
            // 系统要求可见高度 >= 屏幕高度 / 3，否则判定为不可见
            val heightPx = metrics.heightPixels / 2

            // 插入 index 0、index 1，确保它们位于页面内容之前
            content.addView(ScrollDecoyView(activity), 0, ViewGroup.LayoutParams(widthPx, heightPx))
            val secondIndex = if (content.childCount > 1) 1 else 0
            content.addView(ScrollDecoyView(activity), secondIndex, ViewGroup.LayoutParams(widthPx, heightPx))

            true
        } catch (t: Throwable) {
            Log.e(TAG, "installInternal failed", t)
            false
        }
    }

    private fun hasDecoy(content: ViewGroup): Boolean {
        for (i in 0 until content.childCount) {
            if (content.getChildAt(i).tag == DECOY_TAG) {
                return true
            }
        }
        return false
    }

    private fun dpToPx(dp: Int, density: Float): Int {
        val px = (dp * density + 0.5f).toInt()
        return if (px < 4) 4 else px
    }

    /**
     * 透明 ViewGroup 诱饵：始终表现为“可向上滚动”，供系统回顶逻辑命中。
     */
    private class ScrollDecoyView(context: Context) : ViewGroup(context) {

        init {
            tag = DECOY_TAG
            setBackgroundColor(Color.TRANSPARENT)
            isFocusable = false
            isClickable = false
            importantForAccessibility = IMPORTANT_FOR_ACCESSIBILITY_NO
        }

        override fun onLayout(changed: Boolean, l: Int, t: Int, r: Int, b: Int) {
            // 没有子 View，不需要布局
        }

        public override fun computeVerticalScrollRange(): Int = 100

        public override fun computeVerticalScrollOffset(): Int = 50

        public override fun canScrollVertically(direction: Int): Boolean = true
    }
}
