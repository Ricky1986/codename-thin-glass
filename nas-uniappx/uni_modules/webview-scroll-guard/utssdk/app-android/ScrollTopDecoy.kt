// 原生 Kotlin 混编实现：状态栏“回顶诱饵”
package uts.sdk.modules.webviewScrollGuard

import android.app.Activity
import android.content.Context
import android.graphics.Color
import android.graphics.Rect
import android.os.Looper
import android.util.Log
import android.view.View
import android.view.ViewGroup

/**
 * 在页面内容容器最前面插入两个不可见的小 ViewGroup，
 * 让 HyperOS / MIUI 的“点击状态栏回到顶部”遍历提前命中并停止，
 * 避免系统对 web-view 反射调用 loadUrl 导致页面重载白屏。
 *
 * 诱饵不依赖真实滚动：直接覆写滚动相关的判定方法，始终表现为“可向上滚动”。
 */
object ScrollTopDecoy {

    private const val TAG = "ScrollTopDecoy"
    private const val DECOY_TAG = "scroll_top_decoy"
    private const val DP_SIZE = 4

    /**
     * 安装诱饵。
     *
     * @param activity 目标 Activity
     * @return true 表示已安装或此前已安装；false 表示安装失败（不影响页面）
     */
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
            Log.d(TAG, "install: content=$content childCount=${content.childCount} class=${content.javaClass.name}")

            if (hasDecoy(content)) {
                Log.d(TAG, "install: decoy already exists")
                return true
            }

            val metrics = activity.resources.displayMetrics
            val density = metrics.density
            // 系统的 isViewOnScreen 要求 View 高度 >= 屏幕高度 / 3，否则判定为不可见
            val widthPx = dpToPx(DP_SIZE, density)
            val heightPx = metrics.heightPixels / 2

            // 插入 index 0、index 1，确保位于页面前
            content.addView(ScrollDecoyView(activity), 0, createParams(widthPx, heightPx))
            val secondIndex = if (content.childCount > 1) 1 else 0
            content.addView(ScrollDecoyView(activity), secondIndex, createParams(widthPx, heightPx))

            Log.d(TAG, "install: decoys added, childCount=${content.childCount}")

            // 下一帧打印诱饵状态，便于验证系统的可滚动判定
            content.post {
                for (i in 0 until content.childCount) {
                    val child = content.getChildAt(i)
                    if (child is ScrollDecoyView) {
                        val rect = Rect()
                        val visible = child.getGlobalVisibleRect(rect)
                        Log.d(
                            TAG,
                            "decoy state: index=$i visible=$visible rect=$rect " +
                                "size=${child.width}x${child.height} attached=${child.isAttachedToWindow}"
                        )
                    }
                }
            }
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

    private fun createParams(widthPx: Int, heightPx: Int): ViewGroup.LayoutParams {
        return ViewGroup.LayoutParams(widthPx, heightPx)
    }

    private fun dpToPx(dp: Int, density: Float): Int {
        val px = (dp * density + 0.5f).toInt()
        return if (px < 4) 4 else px
    }

    /**
     * 极小的透明 ViewGroup 诱饵：始终表现为“可向上滚动”，供系统回顶逻辑命中。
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

        override fun onAttachedToWindow() {
            super.onAttachedToWindow()
            Log.d(TAG, "decoy attached")
        }

        override fun onDetachedFromWindow() {
            super.onDetachedFromWindow()
            Log.d(TAG, "decoy detached")
        }

        public override fun computeVerticalScrollRange(): Int {
            Log.d(TAG, "decoy computeVerticalScrollRange called")
            return 100
        }

        public override fun computeVerticalScrollOffset(): Int {
            Log.d(TAG, "decoy computeVerticalScrollOffset called")
            return 50
        }

        public override fun canScrollVertically(direction: Int): Boolean {
            Log.d(TAG, "decoy canScrollVertically called direction=$direction")
            return true
        }
    }
}
