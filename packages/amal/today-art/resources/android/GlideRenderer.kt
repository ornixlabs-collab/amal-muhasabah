package com.amal.plugins.today_art

import androidx.compose.animation.animateContentSize
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import com.nativephp.mobile.ui.nativerender.NativeUINode
import com.nativephp.mobile.ui.nativerender.NodeView

/** A column whose height follows its content smoothly instead of jumping. */
object GlideRenderer {
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val sized = if (node.moves()) Modifier.animateContentSize(glide(true, 380)) else Modifier
        Column(modifier.fillMaxWidth().then(sized)) {
            node.children.forEach { NodeView(node = it) }
        }
    }
}
