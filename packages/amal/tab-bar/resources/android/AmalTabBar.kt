package com.amal.plugins.tab_bar

import android.content.Context
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.animateColorAsState
import androidx.compose.animation.animateContentSize
import androidx.compose.animation.core.Spring
import androidx.compose.animation.core.animateDpAsState
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.animation.expandHorizontally
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.shrinkHorizontally
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.interaction.collectIsPressedAsState
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.RowScope
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBars
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.windowInsetsBottomHeight
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.scale
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.hapticfeedback.HapticFeedbackType
import androidx.compose.ui.platform.LocalHapticFeedback
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.role
import androidx.compose.ui.semantics.selected
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.nativephp.mobile.ui.MaterialIcon
import com.nativephp.mobile.ui.NativeUIThemeProvider
import com.nativephp.mobile.ui.nativerender.NativeTabDescriptor
import com.nativephp.mobile.ui.nativerender.NativeTabPresentationConfiguration
import com.nativephp.mobile.ui.nativerender.NativeTabPresentationContext
import com.nativephp.mobile.ui.nativerender.NativeTabPresentationRegistry
import com.nativephp.mobile.ui.nativerender.NativeTabRole

/**
 * Registers the app's two bottom bars. NativePHP keeps owning the tabs,
 * selection and navigation; these only draw the bar.
 *
 *  - amal:classic — full-width bar, hairline on top, a gold tick over the
 *    active tab, icon and label on every tab.
 *  - amal:pill    — floating rounded capsule; the active tab grows into a
 *    pill with its label, the others show their icon only.
 *
 * Colours come from config('amal.tab_bar') for light and dark, so the bar
 * follows the system theme without a new publish.
 */
fun registerAmalTabBar(@Suppress("UNUSED_PARAMETER") context: Context) {
    NativeTabPresentationRegistry.register("amal:classic") { ctx -> ClassicBar(ctx) }
    NativeTabPresentationRegistry.register("amal:pill") { ctx -> PillBar(ctx) }
}

private val TabSpring = spring<Float>(dampingRatio = Spring.DampingRatioNoBouncy, stiffness = Spring.StiffnessMediumLow)

private class Palette(
    val bar: Color,
    val line: Color,
    val active: Color,
    val inactive: Color,
    val tick: Color,
    val capsule: Color,
    val pill: Color,
    val onPill: Color,
    val page: Color,
)

@Composable
private fun palette(configuration: NativeTabPresentationConfiguration): Palette {
    val dark = isSystemInDarkTheme()
    val values = configuration.objectValue(if (dark) "dark" else "light").orEmpty()
    fun colour(key: String, fallback: Long) = parseCssHex(values[key] as? String) ?: Color(fallback)

    return if (dark) Palette(
        bar = colour("bar", 0xFF072A21), line = colour("line", 0x29E3CF98),
        active = colour("active", 0xFFE3CF98), inactive = colour("inactive", 0xFF93AEA3),
        tick = colour("tick", 0xFFE3CF98), capsule = colour("capsule", 0xFF0F4234),
        pill = colour("pill", 0xFFE3CF98), onPill = colour("on_pill", 0xFF0A3A2E),
        page = colour("page", 0xFF0A3A2E),
    ) else Palette(
        bar = colour("bar", 0xFFFFFDF7), line = colour("line", 0xFFD9CFB5),
        active = colour("active", 0xFF0D4A3A), inactive = colour("inactive", 0xFF5A6962),
        tick = colour("tick", 0xFFB8913A), capsule = colour("capsule", 0xFFFFFDF7),
        pill = colour("pill", 0xFF0D4A3A), onPill = colour("on_pill", 0xFFFBF8F0),
        page = colour("page", 0xFFFBF8F0),
    )
}

/** CSS #RRGGBB or #RRGGBBAA → Color; null when malformed. */
private fun parseCssHex(value: String?): Color? {
    val hex = value?.removePrefix("#") ?: return null
    return try {
        when (hex.length) {
            6 -> Color(("FF$hex").toLong(16))
            8 -> Color((hex.substring(6) + hex.substring(0, 6)).toLong(16))
            else -> null
        }
    } catch (_: NumberFormatException) {
        null
    }
}

@Composable
private fun chromeFont(configuration: NativeTabPresentationConfiguration): FontFamily? =
    remember(configuration) {
        configuration.string("font")?.let { NativeUIThemeProvider.resolveChromeFontFamily(it) }
    }

/** Tabs that can be drawn: search tabs belong to the iOS capsule and are skipped. */
private fun NativeTabPresentationContext.visibleTabs(): List<NativeTabDescriptor> =
    tabs.filter { it.role != NativeTabRole.SEARCH }

/**
 * A tappable tab area: no ripple, a soft press scale and a light tick of
 * haptics when it changes tab; announced as a selectable tab.
 */
@Composable
private fun Modifier.tabPress(
    tab: NativeTabDescriptor,
    active: Boolean,
    ctx: NativeTabPresentationContext,
): Modifier {
    val interaction = remember { MutableInteractionSource() }
    val pressed by interaction.collectIsPressedAsState()
    val scale by animateFloatAsState(if (pressed) 0.9f else 1f, TabSpring, label = "tab_press")
    val haptics = LocalHapticFeedback.current

    return this
        .semantics {
            role = Role.Tab
            selected = active
            contentDescription = tab.accessibilityLabel
        }
        .clickable(interactionSource = interaction, indication = null) {
            if (!active) haptics.performHapticFeedback(HapticFeedbackType.TextHandleMove)
            ctx.activate(tab.id)
        }
        .scale(scale)
}

@Composable
private fun TabIcon(tab: NativeTabDescriptor, tint: Color, size: Dp) {
    val badge = tab.badge
    if (badge == null && !tab.showsNews) {
        MaterialIcon(name = tab.icon, contentDescription = null, size = size, tint = tint)
        return
    }

    BadgedBox(badge = { Badge { if (badge != null) Text(badge) } }) {
        MaterialIcon(name = tab.icon, contentDescription = null, size = size, tint = tint)
    }
}

@Composable
private fun ClassicBar(ctx: NativeTabPresentationContext) {
    if (ctx.isHidden) return

    val colours = palette(ctx.configuration)
    val font = chromeFont(ctx.configuration)

    Column(Modifier.fillMaxWidth().background(colours.bar)) {
        Box(Modifier.fillMaxWidth().height(1.dp).background(colours.line))
        Row(Modifier.fillMaxWidth().height(64.dp).padding(horizontal = 6.dp)) {
            ctx.visibleTabs().forEach { tab ->
                ClassicTab(tab, tab.id == ctx.selectedTabIdentifier, ctx, colours, font)
            }
        }
        Spacer(Modifier.windowInsetsBottomHeight(WindowInsets.navigationBars))
    }
}

@Composable
private fun RowScope.ClassicTab(
    tab: NativeTabDescriptor,
    active: Boolean,
    ctx: NativeTabPresentationContext,
    colours: Palette,
    font: FontFamily?,
) {
    val tint by animateColorAsState(if (active) colours.active else colours.inactive, tween(220), label = "tab_tint")
    val tickWidth by animateDpAsState(if (active) 22.dp else 0.dp, tween(260), label = "tab_tick")

    Box(Modifier.weight(1f).fillMaxHeight().tabPress(tab, active, ctx)) {
        Box(
            Modifier
                .align(Alignment.TopCenter)
                .width(tickWidth)
                .height(2.dp)
                .clip(RoundedCornerShape(bottomStart = 2.dp, bottomEnd = 2.dp))
                .background(colours.tick)
        )
        Column(
            Modifier.align(Alignment.Center),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(4.dp),
        ) {
            TabIcon(tab, tint, 22.dp)
            Text(
                text = tab.label,
                color = tint,
                fontSize = 12.sp,
                fontFamily = font,
                fontWeight = if (active) FontWeight.SemiBold else FontWeight.Medium,
                maxLines = 1,
            )
        }
    }
}

@Composable
private fun PillBar(ctx: NativeTabPresentationContext) {
    if (ctx.isHidden) return

    val colours = palette(ctx.configuration)
    val font = chromeFont(ctx.configuration)
    val capsule = RoundedCornerShape(30.dp)

    Column(Modifier.fillMaxWidth().background(colours.page)) {
        Row(
            Modifier
                .padding(start = 16.dp, end = 16.dp, top = 6.dp, bottom = 10.dp)
                .fillMaxWidth()
                .height(60.dp)
                .shadow(elevation = 12.dp, shape = capsule, clip = false)
                .clip(capsule)
                .background(colours.capsule)
                .border(1.dp, colours.line, capsule)
                .padding(horizontal = 8.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            ctx.visibleTabs().forEach { tab ->
                PillTab(tab, tab.id == ctx.selectedTabIdentifier, ctx, colours, font)
            }
        }
        Spacer(Modifier.windowInsetsBottomHeight(WindowInsets.navigationBars))
    }
}

@Composable
private fun RowScope.PillTab(
    tab: NativeTabDescriptor,
    active: Boolean,
    ctx: NativeTabPresentationContext,
    colours: Palette,
    font: FontFamily?,
) {
    val fill by animateColorAsState(if (active) colours.pill else colours.pill.copy(alpha = 0f), tween(240), label = "pill_fill")
    val tint by animateColorAsState(if (active) colours.onPill else colours.inactive, tween(240), label = "pill_tint")

    // The active tab takes the width its label needs; the rest share what is left.
    val slot = if (active) Modifier else Modifier.weight(1f)

    Box(slot.fillMaxHeight().tabPress(tab, active, ctx), contentAlignment = Alignment.Center) {
        Row(
            Modifier
                .animateContentSize(spring(stiffness = Spring.StiffnessMediumLow))
                .height(40.dp)
                .clip(RoundedCornerShape(20.dp))
                .background(fill)
                .padding(horizontal = if (active) 14.dp else 8.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            TabIcon(tab, tint, 20.dp)
            AnimatedVisibility(
                visible = active,
                enter = fadeIn(tween(200)) + expandHorizontally(),
                exit = fadeOut(tween(120)) + shrinkHorizontally(),
            ) {
                Text(
                    text = tab.label,
                    color = tint,
                    fontSize = 13.sp,
                    fontFamily = font,
                    fontWeight = FontWeight.SemiBold,
                    maxLines = 1,
                    softWrap = false,
                    modifier = Modifier.padding(start = 6.dp),
                )
            }
        }
    }
}
