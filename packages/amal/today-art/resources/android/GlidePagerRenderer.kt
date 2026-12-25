package com.amal.plugins.today_art

import android.util.Log
import androidx.compose.animation.core.tween
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.runtime.snapshotFlow
import androidx.compose.ui.Modifier
import com.nativephp.mobile.ui.nativerender.NativeElementBridge
import com.nativephp.mobile.ui.nativerender.NativeUINode
import com.nativephp.mobile.ui.nativerender.NodeView
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.distinctUntilChanged

/**
 * A horizontal pager whose programmatic moves glide instead of jumping:
 * when PHP asks for another page, it waits `delay` ms (so a finishing
 * animation on the current page can play) and then slides there. Swipes
 * report the settled page to `on_page_change`, as the stock pager does.
 */
object GlidePagerRenderer {
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val p = node.props
        val pages = node.children
        val count = pages.size.coerceAtLeast(1)
        val requested = p.getInt("page", 0).coerceIn(0, count - 1)
        val callback = p.getCallbackId("on_page_change")
        val pause = p.getInt("delay", 0).toLong()
        val moves = node.moves()
        val state = rememberPagerState(initialPage = requested) { pages.size }
        var lastReported by remember { mutableIntStateOf(requested) }

        // A page PHP asks for that the pager is not on is a programmatic move;
        // an echo of a swipe already matches the current page and does nothing.
        LaunchedEffect(requested) {
            if (requested == state.currentPage) return@LaunchedEffect
            Log.d("AmalGlidePager", "glide ${state.currentPage} -> $requested after ${pause}ms")
            lastReported = requested
            if (!moves) {
                state.scrollToPage(requested)
                return@LaunchedEffect
            }
            if (pause > 0) delay(pause)
            state.animateScrollToPage(requested, animationSpec = tween(650, easing = SOFT))
        }

        if (callback != 0) {
            LaunchedEffect(state, callback) {
                snapshotFlow { state.settledPage }
                    .distinctUntilChanged()
                    .collect { index ->
                        if (index != lastReported) {
                            lastReported = index
                            NativeElementBridge.sendTabChangeEvent(callback, node.id, index)
                        }
                    }
            }
        }

        HorizontalPager(state = state, modifier = modifier, beyondViewportPageCount = 1, key = { pages.getOrNull(it)?.id ?: it }) { index ->
            Box(Modifier.fillMaxSize()) {
                pages.getOrNull(index)?.let { NodeView(node = it) }
            }
        }
    }
}
