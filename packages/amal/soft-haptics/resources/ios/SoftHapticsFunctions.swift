import Foundation
import UIKit

/// Gentle haptics on iOS: soft/light impacts and the success notification.
enum SoftHapticsFunctions {

    class Play: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let style = parameters["style"] as? String ?? "tick"

            DispatchQueue.main.async {
                switch style {
                case "success", "celebrate":
                    UINotificationFeedbackGenerator().notificationOccurred(.success)
                case "select":
                    UISelectionFeedbackGenerator().selectionChanged()
                default:
                    UIImpactFeedbackGenerator(style: .soft).impactOccurred(intensity: 0.5)
                }
            }

            return BridgeResponse.success(data: ["played": true, "style": style])
        }
    }
}
