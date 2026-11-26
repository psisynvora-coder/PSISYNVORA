package iec

import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.annotation.Keyword
import com.kms.katalon.core.testobject.ConditionType
import com.kms.katalon.core.testobject.TestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import internal.GlobalVariable as GlobalVariable

public class Helper {

    @Keyword
    static TestObject css(String selector) {
        TestObject to = new TestObject(selector)
        to.addProperty('css', ConditionType.EQUALS, selector)
        return to
    }

    @Keyword
    static TestObject xpath(String expr) {
        TestObject to = new TestObject(expr)
        to.addProperty('xpath', ConditionType.EQUALS, expr)
        return to
    }

    @Keyword
    static void login(String roleValue, String username, String password) {
        WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/login')
        WebUI.waitForPageLoad(10)
        WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Login/select_role'), roleValue, false)
        WebUI.setText(findTestObject('Object Repository/Page_Login/input_username'), username)
        WebUI.setText(findTestObject('Object Repository/Page_Login/input_password'), password)
        WebUI.click(findTestObject('Object Repository/Page_Login/btn_masuk'))
        WebUI.delay(1)
        WebUI.waitForPageLoad(10)
    }

    @Keyword
    static void confirmModal() {
        TestObject btn = findTestObject('Object Repository/Common_Navigasi/btn_modal_konfirmasi_lanjut')
        WebUI.waitForElementVisible(btn, 5)
        WebUI.click(btn)
        WebUI.delay(1)
        WebUI.waitForPageLoad(10)
    }

    @Keyword
    static void logout() {
        WebUI.click(findTestObject('Object Repository/Common_Navigasi/btn_profil_dropdown'))
        WebUI.waitForElementVisible(findTestObject('Object Repository/Common_Navigasi/btn_keluar_dropdown'), 5)
        WebUI.click(findTestObject('Object Repository/Common_Navigasi/btn_keluar_dropdown'))
        confirmModal()
    }
}